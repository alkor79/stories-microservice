<?php

namespace App\Tests\Integration\Service;

use App\Service\RedisService;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\RedisAdapter;

/**
 * Exercises RedisService against the real, isolated test Redis index
 * configured via REDIS_DSN in .env.test (never the dev keyspace on index 0).
 */
final class RedisServiceTest extends KernelTestCase
{
    private RedisService $redisService;
    private \Redis $rawRedis;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->redisService = self::getContainer()->get(RedisService::class);

        $this->rawRedis = RedisAdapter::createConnection($_ENV['REDIS_DSN']);
        $this->rawRedis->flushDB();
    }

    protected function tearDown(): void
    {
        $this->rawRedis->flushDB();
        parent::tearDown();
    }

    public function testStoreAndGetJsonHashRoundTrips(): void
    {
        $key = 'test:hash:'.uniqid();
        $data = ['foo' => 'bar', 'nested' => ['a' => 1]];

        self::assertTrue($this->redisService->storeJsonHash($key, $data));
        self::assertSame($data, $this->redisService->getJsonHash($key));
    }

    public function testGetJsonHashReturnsNullForMissingKey(): void
    {
        self::assertNull($this->redisService->getJsonHash('test:missing:'.uniqid()));
    }

    public function testAddToOrderedSetAndGetFromOrderedSetByScore(): void
    {
        $key = 'test:zset:'.uniqid();

        self::assertTrue($this->redisService->addToOrderedSet($key, 10.0, 'member-a'));
        self::assertTrue($this->redisService->addToOrderedSet($key, 20.0, 'member-b'));

        self::assertSame(['member-a'], $this->redisService->getFromOrderedSetByScore($key, 0, 15));
        self::assertSame(['member-a', 'member-b'], $this->redisService->getFromOrderedSetByScore($key, 0, 100));
    }

    public function testAddLikeForIpIsReadableByGetLikeByIp(): void
    {
        $ip = '203.0.113.5';
        $future = (new DateTime('+1 hour'))->getTimestamp();

        $this->redisService->addLikeforIP($ip, 999, $future);

        $likes = $this->redisService->getLikebyIp($ip);
        self::assertArrayHasKey('item:999', $likes);
    }

    public function testGetLikeByIpPrunesExpiredEntries(): void
    {
        $ip = '203.0.113.9';
        $past = (new DateTime('-1 hour'))->getTimestamp();

        $this->redisService->addLikeforIP($ip, 1, $past);

        self::assertSame([], $this->redisService->getLikebyIp($ip));
    }

    public function testRemoveLikeForIp(): void
    {
        $ip = '203.0.113.20';
        $future = (new DateTime('+1 hour'))->getTimestamp();

        $this->redisService->addLikeforIP($ip, 42, $future);
        self::assertArrayHasKey('item:42', $this->redisService->getLikebyIp($ip));

        $this->redisService->removeLikeforIP($ip, 42);
        self::assertArrayNotHasKey('item:42', $this->redisService->getLikebyIp($ip));
    }
}
