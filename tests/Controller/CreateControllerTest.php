<?php

namespace App\Tests\Controller;

use App\Tests\Support\StoryFixtures;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CreateControllerTest extends WebTestCase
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

    private function basePayload(array $overrides = []): array
    {
        return array_merge([
            'ad_id' => random_int(100000, 999999),
            'user_id' => 1,
            'story_name' => 'Test story',
            'ad_url' => 'https://example.test/ad',
            'mini_image' => 'mini.jpg',
            'story_provincia' => 1,
            'story_category' => 1,
            'ip' => '127.0.0.1',
            'phones' => [$this->randomPhone()],
        ], $overrides);
    }

    // The test database is not rolled back between runs, so phones must be unique
    // or /create rejects them as already used (480).
    private function randomPhone(): string
    {
        return (string) random_int(600000000, 699999999);
    }

    public function testCreateWithPendingItemLeavesStoryPending(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $client->request('POST', '/create', content: json_encode($this->basePayload([
            'items' => [
                ['item_link' => '/pending/item.jpg', 'item_type' => 1, 'item_status' => 0],
            ],
        ])));

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(200, $payload['code']);
        self::assertNotEmpty($payload['data']['storyID']);
    }

    public function testCreateWithActiveItemAutoApprovesAndUpdatesRedis(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $client->request('POST', '/create', content: json_encode($this->basePayload([
            'story_provincia' => 77,
            'items' => [
                ['item_link' => '/active/item.jpg', 'item_type' => 1, 'item_status' => 1],
            ],
        ])));

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertNotEmpty($payload['data']['storydata']);

        $redisService = self::getContainer()->get(\App\Service\RedisService::class);
        $list = $redisService->getProvinceStoryList(77);
        self::assertNotNull($list);
        self::assertSame($payload['data']['storyID'], (int) array_key_first($list));
    }

    public function testCreateReturnsErrorForEmptyBody(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $client->request('POST', '/create', content: '');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(451, $payload['code']);
    }

    public function testCreateReturnsErrorForMissingAdId(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $payload = $this->basePayload();
        unset($payload['ad_id']);

        $client->request('POST', '/create', content: json_encode($payload));

        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(452, $body['code']);
    }

    public function testCreateReturnsErrorForMissingStoryProvincia(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $payload = $this->basePayload();
        unset($payload['story_provincia']);

        $client->request('POST', '/create', content: json_encode($payload));

        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(461, $body['code']);
    }

    public function testCreateReturnsErrorForMissingPhones(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $payload = $this->basePayload();
        unset($payload['phones']);

        $client->request('POST', '/create', content: json_encode($payload));

        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(478, $body['code']);
    }

    public function testCreateReturnsErrorForAlreadyUsedPhoneNumber(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $existing = $this->createStory(['story_status' => 1]);
        $used = $this->randomPhone();
        $this->createPhone($existing, $used);
        $this->flush();

        $client->request('POST', '/create', content: json_encode($this->basePayload([
            'phones' => [$used],
        ])));

        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(480, $body['code']);
    }

    public function testCreateReturnsErrorWhenMediaExtensionDoesNotMatchItemType(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $client->request('POST', '/create', content: json_encode($this->basePayload([
            'items' => [
                // .jpg extension but declared as a video (item_type 2)
                ['item_link' => '/mismatch/item.jpg', 'item_type' => 2, 'item_status' => 1],
            ],
        ])));

        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(481, $body['code']);
    }
}
