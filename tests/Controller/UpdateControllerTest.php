<?php

namespace App\Tests\Controller;

use App\Tests\Support\StoryFixtures;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class UpdateControllerTest extends WebTestCase
{
    use StoryFixtures;

    public function testIndex(): void
    {
        $client = static::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);
        $client->request('GET', '/update');

        self::assertResponseIsSuccessful();
    }

    public function testAddItemsRefusesMoreThanTenActiveItems(): void
    {
        $client = static::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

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
}
