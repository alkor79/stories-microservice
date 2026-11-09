<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ViewControllerTest extends WebTestCase
{
    public function testViewReturnsItemNotFoundForUnknownCode(): void
    {
        $client = static::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);
        $client->request('POST', '/view', content: json_encode(['code' => 'does-not-exist', 'ip' => '127.0.0.1']));

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame(470, $payload['code']);
    }
}
