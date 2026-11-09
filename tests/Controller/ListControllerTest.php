<?php

namespace App\Tests\Controller;

use App\Service\RedisService;
use App\Tests\Support\StoryFixtures;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ListControllerTest extends WebTestCase
{
    use StoryFixtures;

    protected function setUp(): void
    {
        $this->flushTestRedis();
    }

    protected function tearDown(): void
    {
        $this->flushTestRedis();
        parent::tearDown();
    }

    public function testCityListReturnsErrorWhenNothingIsCached(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $client->request('GET', '/citylist/nowhere/0/127.0.0.1');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(471, $payload['code']);
    }

    public function testCityListReturnsStoriesSeededInRedis(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $story = $this->createStory(['story_city' => 'madrid', 'story_category' => 3]);
        $this->createItem($story, ['item_status' => 1]);
        $this->flush();

        $redisService = self::getContainer()->get(RedisService::class);
        $redisService->addStorytoCityListJson('madrid', $story->getStory(['active', 'notexpired']));

        $client->request('GET', '/citylist/madrid/0/127.0.0.1');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame($story->getStoryName(), $payload['data'][0]['story_name']);
    }

    public function testProvinceListReturnsErrorWhenNothingExists(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $client->request('GET', '/provincelist/999/0/127.0.0.1');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(471, $payload['code']);
    }

    public function testProvinceListReturnsStoriesSeededInRedis(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $story = $this->createStory(['story_status' => 1, 'story_provincia' => 88]);
        $this->createItem($story, ['item_status' => 1]);
        $this->flush();

        $redisService = self::getContainer()->get(RedisService::class);
        $redisService->addStorytoProvinceListJson(88, $story->getStory(['active', 'notexpired']));

        $client->request('GET', '/provincelist/88/0/127.0.0.1');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame($story->getStoryName(), $payload['data'][0]['story_name']);
    }
}
