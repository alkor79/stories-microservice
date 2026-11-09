<?php

namespace App\Tests\Integration\Service;

use App\Entity\StoryHistory;
use App\Entity\StoryItems;
use App\Entity\StoryStories;
use App\Service\RedisService;
use App\Service\StoryUserService;
use DateTime;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\RedisAdapter;

/**
 * Exercises StoryUserService::updatePath against the real test database
 * (***REMOVED***_test, rolled back per test by dama/doctrine-test-bundle) and the
 * real, isolated test Redis index configured via REDIS_DSN in .env.test.
 */
final class StoryUserServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private RedisService $redisService;
    private StoryUserService $service;
    private \Redis $rawRedis;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->redisService = $container->get(RedisService::class);
        $this->service = $container->get(StoryUserService::class);

        // Guard against leftover keys from a previous failed run before each test.
        $this->rawRedis = RedisAdapter::createConnection($_ENV['REDIS_DSN']);
        $this->rawRedis->flushDB();
    }

    protected function tearDown(): void
    {
        $this->rawRedis->flushDB();
        parent::tearDown();
    }

    public function testUpdatePathUpdatesItemLinkAndRecordsHistory(): void
    {
        // Unique links: the test database is not rolled back between runs.
        $old = '/old/'.uniqid('', true).'.jpg';
        $story = $this->persistStory();
        $item = $this->persistActiveItem($story, $old);
        $this->em->flush();

        $result = $this->service->updatePath($old, '/new/path.jpg');

        self::assertTrue($result);

        $this->em->clear();
        $refreshedItem = $this->em->getRepository(StoryItems::class)->find($item->getId());
        self::assertSame('/new/path.jpg', $refreshedItem->getItemLink());

        $histories = $this->em->getRepository(StoryHistory::class)->findBy(['story_id' => $story->getId()]);
        self::assertCount(1, $histories);
        self::assertSame('replace_item', $histories[0]->getStoryAction());
        self::assertSame('N/A', $histories[0]->getIp());
    }

    public function testUpdatePathDoesNothingWhenNoItemMatchesTheOldPath(): void
    {
        $result = $this->service->updatePath('/does/not/exist.jpg', '/new/path.jpg');

        self::assertTrue($result);
    }

    public function testUpdatePathRefreshesRedisProvinceListForActiveUnexpiredItems(): void
    {
        $story = $this->persistStory(provincia: 42);
        $old = '/old2/'.uniqid('', true).'.jpg';
        $this->persistActiveItem($story, $old);
        $this->em->flush();

        $this->service->updatePath($old, '/new2/path.jpg');

        $list = $this->redisService->getProvinceStoryList(42);
        self::assertNotNull($list);
        self::assertArrayHasKey($story->getId(), $list);
    }

    private function persistStory(int $provincia = 1): StoryStories
    {
        $story = new StoryStories();
        $story->setAdId(random_int(100000, 999999));
        $story->setUserId(1);
        $story->setStoryName('Integration Test Story');
        $story->setCreationDate(new DateTime('now', new DateTimeZone('Europe/Madrid')));
        $story->setPhone('600000000');
        $story->setMiniImage('mini.jpg');
        $story->setExpirationDate(new DateTime('+1 day', new DateTimeZone('Europe/Madrid')));
        $story->setStoryStatus(1);
        $story->setStoryProvincia($provincia);
        $story->setAdUrl('https://example.test/ad');
        $story->setStoryCategory(1);

        $this->em->persist($story);

        return $story;
    }

    private function persistActiveItem(StoryStories $story, string $itemLink): StoryItems
    {
        $item = new StoryItems();
        $item->setItemLink($itemLink);
        $item->setItemType(1);
        $item->setItemStatus(1);
        $item->setLikes(0);
        $item->setItemExpire(new DateTime('+1 day', new DateTimeZone('Europe/Madrid')));
        $story->addStoryItem($item);

        $this->em->persist($item);

        return $item;
    }
}
