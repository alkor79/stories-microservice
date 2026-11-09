<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class UpdateControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);
        $client->request('GET', '/update');

        self::assertResponseIsSuccessful();
    }
}
