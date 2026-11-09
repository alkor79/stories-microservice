<?php

namespace App\Tests\Controller;

use App\Entity\StoryStories;
use App\Service\RedisService;
use App\Tests\Support\StoryFixtures;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class UpdateControllerTest extends WebTestCase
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

    private function client(): KernelBrowser
    {
        return static::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);
    }

    /** @return array<string, mixed> */
    private function post(KernelBrowser $client, string $path, array $body): array
    {
        $client->request('POST', $path, content: json_encode($body));

        return json_decode($client->getResponse()->getContent(), true) ?? [];
    }

    private function reload(int $storyId): StoryStories
    {
        $this->em()->clear();

        return $this->em()->find(StoryStories::class, $storyId);
    }

    /** An approved story whose single item is active and not expired. */
    private function activeStory(array $overrides = []): StoryStories
    {
        $story = $this->createStory($overrides + [
            'ad_id' => random_int(1000000, 9999999),
            'story_status' => 1,
        ]);
        $this->createItem($story, ['item_status' => 1]);
        $this->flush();

        return $story;
    }

    public function testIndex(): void
    {
        $client = $this->client();
        $client->request('GET', '/update');

        self::assertResponseIsSuccessful();
    }

    public function testAddItemsRefusesMoreThanTenActiveItems(): void
    {
        $client = $this->client();

        $story = $this->createStory(['story_status' => 1]);
        for ($i = 0; $i < 10; $i++) {
            $this->createItem($story, ['item_status' => 1]);
        }
        $this->flush();

        $client->request('POST', '/update/'.$story->getId().'/additems', content: json_encode([
            'ip' => '127.0.0.1',
            'created_by_admin' => 0,
            'items' => [
                ['item_link' => '/extra/item.jpg', 'item_type' => 1, 'item_status' => 1],
            ],
        ]));

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(466, $payload['code']);
        self::assertStringContainsString('10', $payload['error']);
    }

    public function testDetailsUpdatesTheProvinceListInRedis(): void
    {
        $client = $this->client();
        $story = $this->activeStory(['story_provincia' => 55]);

        $body = $this->post($client, '/update/'.$story->getId().'/details', [
            'story_name' => 'Renamed story',
            'mini_image' => 'new-mini.jpg',
            'ip' => '127.0.0.1',
            'created_by_admin' => 0,
        ]);

        self::assertSame(200, $body['code']);
        $list = self::getContainer()->get(RedisService::class)->getProvinceStoryList(55);
        self::assertNotNull($list);
        self::assertSame('Renamed story', $list[$story->getId()]['story_name']);
    }

    public function testDetailsWithoutAnyChangeReturnsNothingChanged(): void
    {
        $client = $this->client();
        $story = $this->activeStory();

        $body = $this->post($client, '/update/'.$story->getId().'/details', [
            'ip' => '127.0.0.1',
            'created_by_admin' => 0,
        ]);

        self::assertSame(450, $body['code']);
    }

    public function testChangeDetailsWithoutAnyChangeReturnsNothingChanged(): void
    {
        $client = $this->client();
        $story = $this->activeStory(['user_id' => 31]);

        $body = $this->post($client, '/update/changedetails', [
            'ad_id' => $story->getAdId(),
            'user_id' => 31,
            'ip' => '127.0.0.1',
            'created_by_admin' => 0,
        ]);

        self::assertSame(450, $body['code']);
    }

    public function testAdminCanChangeLocationWithoutUserId(): void
    {
        $client = $this->client();
        $story = $this->activeStory(['story_provincia' => 10, 'story_category' => 1]);

        $body = $this->post($client, '/update/'.$story->getAdId().'/changelocation', [
            'ad_id' => $story->getAdId(),
            'created_by_admin' => 9,
            'ip' => '127.0.0.1',
            'categoria' => 1,
            'provincia' => 11,
            'city' => 'valencia',
        ]);

        self::assertSame(200, $body['code']);
        $reloaded = $this->reload($story->getId());
        self::assertSame(11, (int) $reloaded->getStoryProvincia());
        self::assertSame('valencia', $reloaded->getStoryCity());
    }

    public function testChangeLocationRemovesTheStoryFromTheOldCityList(): void
    {
        $client = $this->client();
        $story = $this->activeStory(['story_provincia' => 10, 'story_category' => 1, 'story_city' => 'madrid']);
        $redis = self::getContainer()->get(RedisService::class);
        $redis->addStorytoCityListJson('madrid', $story->getStory(['active', 'notexpired']));

        $body = $this->post($client, '/update/'.$story->getAdId().'/changelocation', [
            'ad_id' => $story->getAdId(),
            'user_id' => $story->getUserId(),
            'ip' => '127.0.0.1',
            'categoria' => 1,
            'provincia' => 10,
            'city' => 'sevilla',
        ]);

        self::assertSame(200, $body['code']);
        $redis = self::getContainer()->get(RedisService::class);
        self::assertEmpty($redis->getCityStoryList('madrid'));
        self::assertArrayHasKey($story->getId(), $redis->getCityStoryList('sevilla'));
    }

    public function testAdminCanSuspendAndReactivateWithoutUserId(): void
    {
        $client = $this->client();
        $story = $this->activeStory();

        $suspend = $this->post($client, '/update/suspend', [
            'ad_id' => $story->getAdId(),
            'created_by_admin' => 9,
            'ip' => '127.0.0.1',
        ]);
        self::assertSame(200, $suspend['code']);
        self::assertSame(5, (int) $this->reload($story->getId())->getStoryStatus());

        $reactivate = $this->post($client, '/update/reactivate', [
            'ad_id' => $story->getAdId(),
            'created_by_admin' => 9,
            'ip' => '127.0.0.1',
        ]);
        self::assertSame(200, $reactivate['code']);
        self::assertSame(1, (int) $this->reload($story->getId())->getStoryStatus());
    }

    public function testSuspendReturnsErrorWhenTheStoryDoesNotExist(): void
    {
        $client = $this->client();

        $body = $this->post($client, '/update/suspend', [
            'ad_id' => 987654321,
            'user_id' => 5,
            'ip' => '127.0.0.1',
        ]);

        self::assertSame(459, $body['code']);
    }

    public function testReactivateReturnsErrorWhenThereIsNoSuspendedStory(): void
    {
        $client = $this->client();

        $body = $this->post($client, '/update/reactivate', [
            'ad_id' => 987654321,
            'user_id' => 5,
            'ip' => '127.0.0.1',
        ]);

        self::assertSame(459, $body['code']);
    }
}
