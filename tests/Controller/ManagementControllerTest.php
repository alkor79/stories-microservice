<?php

namespace App\Tests\Controller;

use App\Tests\Support\StoryFixtures;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ManagementControllerTest extends WebTestCase
{
    use StoryFixtures;

    public function testIndex(): void
    {
        $client = static::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);
        $client->request('GET', '/management/');

        self::assertResponseIsSuccessful();
    }

    /**
     * Two stories of the same user: one whose item expires in a few hours, one in three days.
     *
     * @return array{int, int, int} [user id, id of the soon-expiring story, id of the late-expiring story]
     */
    private function seedSoonAndLateStories(): array
    {
        $userId = random_int(1000000, 9999999);

        $soon = $this->createStory(['user_id' => $userId, 'ad_id' => random_int(100000, 999999)]);
        $this->createItem($soon, ['item_status' => 1, 'item_expire' => $this->madrid('+6 hours')]);
        $late = $this->createStory(['user_id' => $userId, 'ad_id' => random_int(100000, 999999)]);
        $this->createItem($late, ['item_status' => 1, 'item_expire' => $this->madrid('+3 days')]);
        $this->flush();

        return [$userId, $soon->getId(), $late->getId()];
    }

    /** @return int[] ids of the stories returned by /management/active */
    private function activeStoryIds(array $filters): array
    {
        $client = self::getContainer()->get('test.client');
        $client->setServerParameter('HTTP_X_API_KEY', 'test-api-key');
        $client->request('POST', '/management/active', content: json_encode($filters + [
            'ip' => '127.0.0.1',
            'created_by_admin' => 1,
        ]));

        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(200, $payload['code']);

        return array_map(static fn (array $story) => $story['id'], $payload['data'] ?? []);
    }

    public function testActiveStoriesRespectExpirationMax(): void
    {
        static::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);
        [$userId, $soonId, $lateId] = $this->seedSoonAndLateStories();

        $ids = $this->activeStoryIds([
            'user_id' => $userId,
            'expiration_max' => $this->madrid('+1 day')->format(DATE_ATOM),
        ]);

        self::assertSame([$soonId], $ids);
    }

    public function testActiveStoriesRespectExpirationMin(): void
    {
        static::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);
        [$userId, $soonId, $lateId] = $this->seedSoonAndLateStories();

        $ids = $this->activeStoryIds([
            'user_id' => $userId,
            'expiration_min' => $this->madrid('+2 days')->format(DATE_ATOM),
        ]);

        self::assertSame([$lateId], $ids);
    }

    public function testActiveStoriesWithoutDatesReturnsAllNotYetExpired(): void
    {
        static::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);
        [$userId, $soonId, $lateId] = $this->seedSoonAndLateStories();

        $ids = $this->activeStoryIds(['user_id' => $userId]);

        sort($ids);
        self::assertSame([$soonId, $lateId], $ids);
    }
}
