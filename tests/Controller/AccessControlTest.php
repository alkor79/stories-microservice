<?php

namespace App\Tests\Controller;

use App\Entity\StoryItems;
use App\Entity\StoryStories;
use App\Tests\Support\StoryFixtures;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccessControlTest extends WebTestCase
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

    /** @return array<string, mixed> */
    private function post(KernelBrowser $client, string $path, array $server, array $body): array
    {
        $client->request('POST', $path, server: $server, content: json_encode($body));

        return json_decode($client->getResponse()->getContent(), true);
    }

    private function createPayload(array $items, array $overrides = []): array
    {
        return array_merge([
            'ad_id' => random_int(100000, 999999),
            'user_id' => 7,
            'story_name' => 'Story',
            'ad_url' => 'https://example.test/ad',
            'mini_image' => 'mini.jpg',
            'story_provincia' => 1,
            'story_category' => 1,
            'ip' => '127.0.0.1',
            'phones' => [(string) random_int(600000000, 699999999)],
            'items' => $items,
        ], $overrides);
    }

    /** @dataProvider routes */
    public function testMissingTokenIsRefusedEverywhere(string $method, string $path): void
    {
        $client = self::createClient();
        $client->request($method, $path, content: '{}');

        self::assertResponseStatusCodeSame(401);
    }

    /** @return iterable<array{string, string}> */
    public static function routes(): iterable
    {
        yield ['POST', '/create'];
        yield ['POST', '/like'];
        yield ['POST', '/view'];
        yield ['GET', '/citylist/a/0/127.0.0.1'];
        yield ['GET', '/provincelist/1/0/127.0.0.1'];
        yield ['POST', '/management/pending'];
        yield ['POST', '/management/1/approve'];
        yield ['GET', '/update/1/getphones'];
        yield ['POST', '/update/suspend'];
    }

    public function testWrongTokenIsRefused(): void
    {
        $client = self::createClient();
        $client->request('GET', '/update', server: ['HTTP_X_INTERNAL_TOKEN' => 'nope']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testUserTokenCannotReachManagement(): void
    {
        $client = self::createClient();
        $client->request('POST', '/management/pending', server: $this->userHeaders(), content: json_encode(['ip' => '127.0.0.1', 'created_by_admin' => 1]));

        self::assertResponseStatusCodeSame(403);
    }

    public function testUserTokenCannotSelfApprove(): void
    {
        $client = self::createClient();
        $body = $this->post($client, '/create', $this->userHeaders(), $this->createPayload([
            ['item_link' => '/a/item.jpg', 'item_type' => 1, 'item_status' => 1],
        ]));

        self::assertSame(200, $body['code']);
        self::assertSame(0, (int) $this->em()->find(StoryStories::class, $body['data']['storyID'])->getStoryStatus());
    }

    public function testAdminTokenCanAutoApprove(): void
    {
        $client = self::createClient();
        $body = $this->post($client, '/create', $this->adminHeaders(), $this->createPayload([
            ['item_link' => '/a/item.jpg', 'item_type' => 1, 'item_status' => 1],
        ]));

        self::assertSame(1, (int) $this->em()->find(StoryStories::class, $body['data']['storyID'])->getStoryStatus());
    }

    public function testDangerousLinkIsRejected(): void
    {
        $client = self::createClient();
        $body = $this->post($client, '/create', $this->userHeaders(), $this->createPayload([], ['ad_url' => 'javascript:alert(1)']));

        self::assertSame(486, $body['code']);
    }

    public function testCreateCapsItems(): void
    {
        $client = self::createClient();
        $items = array_fill(0, 11, ['item_link' => '/a/item.jpg', 'item_type' => 1]);
        $body = $this->post($client, '/create', $this->userHeaders(), $this->createPayload($items));

        self::assertSame(479, $body['code']);
    }

    public function testOtherUsersStoryCannotBeEdited(): void
    {
        $client = self::createClient();
        $story = $this->createStory(['user_id' => 7]);
        $this->flush();

        $body = $this->post($client, '/update/'.$story->getId().'/details', $this->userHeaders(), ['user_id' => 8, 'story_name' => 'Hacked', 'ip' => '127.0.0.1']);

        self::assertSame(483, $body['code']);
    }

    /** @dataProvider zeroOrMissingUser */
    public function testOwnerFilterCannotBeSkipped(array $userField): void
    {
        $client = self::createClient();
        $story = $this->createStory(['user_id' => 7]);
        $this->createItem($story);
        $this->flush();

        $body = $this->post($client, '/update/changedetails', $this->userHeaders(), ['ad_id' => $story->getAdId(), 'story_name' => 'Hacked', 'ip' => '127.0.0.1'] + $userField);

        self::assertSame(484, $body['code']);
    }

    /** @return iterable<array{array<string, int>}> */
    public static function zeroOrMissingUser(): iterable
    {
        yield 'zero' => [['user_id' => 0]];
        yield 'missing' => [[]];
    }

    public function testUserTokenCannotClaimAdminToBypassOwnership(): void
    {
        $client = self::createClient();
        $story = $this->createStory(['user_id' => 7]);
        $item = $this->createItem($story);
        $this->flush();

        $body = $this->post($client, '/update/'.$story->getId().'/delete/'.$item->getId(), $this->userHeaders(), ['created_by_admin' => 1, 'user_id' => 8, 'ip' => '127.0.0.1']);

        self::assertSame(483, $body['code']);
    }

    public function testPhonesAreOnlyReadableByTheirOwner(): void
    {
        $client = self::createClient();

        $client->request('GET', '/update/7/getphones', server: $this->userHeaders() + ['HTTP_X_ACTING_USER_ID' => '8']);
        self::assertSame(483, json_decode($client->getResponse()->getContent(), true)['code']);

        $client->request('GET', '/update/7/getphones', server: $this->userHeaders() + ['HTTP_X_ACTING_USER_ID' => '7']);
        self::assertSame(200, json_decode($client->getResponse()->getContent(), true)['code']);
    }

    public function testAdminCanSuspendAndReactivate(): void
    {
        $client = self::createClient();
        $story = $this->createStory(['user_id' => 7, 'story_city' => 'madrid']);
        $item = $this->createItem($story);
        $this->flush();
        $request = ['ad_id' => $story->getAdId(), 'created_by_admin' => 1, 'ip' => '127.0.0.1'];

        self::assertSame(200, $this->post($client, '/update/suspend', $this->adminHeaders(), $request)['code']);
        self::assertSame(200, $this->post($client, '/update/reactivate', $this->adminHeaders(), $request)['code']);

        $this->em()->clear();
        self::assertSame(1, $this->em()->find(StoryItems::class, $item->getId())->getItemStatus());
    }

    public function testViewRejectsInvalidIp(): void
    {
        $client = self::createClient();
        $body = $this->post($client, '/view', $this->userHeaders(), ['code' => 'abc', 'ip' => 'not-an-ip']);

        self::assertSame(463, $body['code']);
    }

    public function testViewIsRateLimitedPerIp(): void
    {
        $client = self::createClient();
        $redis = self::getContainer()->get(\App\Service\RedisService::class);
        for ($i = 0; $i < 120; ++$i) {
            $redis->allowRate('view', '10.0.0.9', 120, 60);
        }

        $body = $this->post($client, '/view', $this->userHeaders(), ['code' => 'abc', 'ip' => '10.0.0.9']);

        self::assertSame(487, $body['code']);
    }

    public function testProvinceListReturnsJson(): void
    {
        $client = self::createClient();
        $story = $this->createStory(['story_provincia' => 66]);
        $this->createItem($story);
        $this->flush();
        self::getContainer()->get(\App\Service\RedisService::class)->addStorytoProvinceListJson(66, $story->getStory(['active', 'notexpired']));

        $client->request('GET', '/provincelist/66/0/127.0.0.1', server: $this->userHeaders());

        self::assertResponseHeaderSame('content-type', 'application/json');
        self::assertSame($story->getStoryName(), json_decode($client->getResponse()->getContent(), true)['data'][0]['story_name']);
    }
}
