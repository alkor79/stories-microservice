<?php

namespace App\Tests\Support;

use App\Entity\StoryHistory;
use App\Entity\StoryItems;
use App\Entity\StoryPhones;
use App\Entity\StoryStories;
use DateTime;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Cache\Adapter\RedisAdapter;

/**
 * Shared entity builders for controller tests. Requires the kernel to already
 * be booted (call self::createClient()/self::bootKernel() first) since it
 * reads services from self::getContainer().
 *
 * story_status: 0=pending, 1=active/approved, 2=disabled/denied, 4=soft-deleted, 5=suspended
 * item_status:  0=pending, 1=active, 4=soft-deleted, 5=suspended
 */
trait StoryFixtures
{
    private function em(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }

    private function madrid(string $modify = 'now'): DateTime
    {
        return new DateTime($modify, new DateTimeZone('Europe/Madrid'));
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createStory(array $overrides = []): StoryStories
    {
        $story = new StoryStories();
        $story->setAdId($overrides['ad_id'] ?? random_int(100000, 999999));
        $story->setUserId($overrides['user_id'] ?? 1);
        $story->setStoryName($overrides['story_name'] ?? 'Fixture Story');
        $story->setCreationDate($overrides['creation_date'] ?? $this->madrid());
        $story->setPhone($overrides['phone'] ?? '600000000');
        $story->setMiniImage($overrides['mini_image'] ?? 'mini.jpg');
        $story->setExpirationDate($overrides['expiration_date'] ?? $this->madrid('+1 day'));
        $story->setStoryStatus($overrides['story_status'] ?? 1);
        $story->setStoryProvincia($overrides['story_provincia'] ?? 1);
        $story->setAdUrl($overrides['ad_url'] ?? 'https://example.test/ad');
        $story->setStoryCategory($overrides['story_category'] ?? 1);
        // CreateController always sets last_change at creation time - default to
        // "now" here too, so getStory()'s DateTime(last_change) never gets null.
        $story->setLastChange($overrides['last_change'] ?? $this->madrid());

        if (array_key_exists('story_city', $overrides)) {
            $story->setStoryCity($overrides['story_city']);
        }

        $this->em()->persist($story);

        return $story;
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createItem(StoryStories $story, array $overrides = []): StoryItems
    {
        $item = new StoryItems();
        $item->setItemLink($overrides['item_link'] ?? ('/fixture/'.uniqid('item', true).'.jpg'));
        $item->setItemType($overrides['item_type'] ?? 1);
        $item->setItemStatus($overrides['item_status'] ?? 1);
        $item->setLikes($overrides['likes'] ?? 0);
        $item->setItemExpire($overrides['item_expire'] ?? $this->madrid('+1 day'));
        $item->setItemCode($overrides['item_code'] ?? bin2hex(random_bytes(8)));

        $story->addStoryItem($item);
        $this->em()->persist($item);

        return $item;
    }

    private function createPhone(StoryStories $story, string $number): StoryPhones
    {
        $phone = new StoryPhones();
        $phone->setPhoneNumber($number);
        $phone->setStory($story);

        $story->addStoryPhone($phone);
        $this->em()->persist($phone);

        return $phone;
    }

    /**
     * @param array<string, mixed> $beforeState
     * @param array<string, mixed> $afterState
     */
    private function createHistory(StoryStories $story, string $action, array $beforeState = [], array $afterState = []): StoryHistory
    {
        $history = new StoryHistory();
        $history->setStoryId($story);
        $history->setActionDate($this->madrid());
        $history->setIp('127.0.0.1');
        $history->setStoryAction($action);
        $history->setBeforeObject($beforeState);
        $history->setAfterObject($afterState);

        $this->em()->persist($history);

        return $history;
    }

    private function flush(): void
    {
        $this->em()->flush();
    }

    private function rawRedis(): \Redis
    {
        return RedisAdapter::createConnection($_ENV['REDIS_DSN']);
    }

    private function flushTestRedis(): void
    {
        $this->rawRedis()->flushDB();
    }
}
