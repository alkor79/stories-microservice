<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LikeControllerTest extends WebTestCase
{
    public function testLikeReturnsItemNotFoundForUnknownCode(): void
    {
        $client = static::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);
        $client->request('POST', '/like', content: json_encode(['code' => 'does-not-exist', 'ip' => '127.0.0.1']));

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(470, $payload['code']);
    }
}
