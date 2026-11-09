<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class MessageControllerTest extends WebTestCase
{
    public function testSendAsyncDispatchesTheGivenMessage(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $client->request('POST', '/api/send-async', content: json_encode(['message' => 'hello world']));

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true);
        self::assertSame('Async message sent', $payload['status']);

        /** @var InMemoryTransport $transport */
        $transport = self::getContainer()->get('messenger.transport.async');
        $sent = $transport->getSent();
        self::assertCount(1, $sent);
        self::assertSame('hello world', $sent[0]->getMessage()->getContent());
    }

    public function testSendAsyncFallsBackToDefaultMessageWhenMissing(): void
    {
        $client = self::createClient([], ['HTTP_X_API_KEY' => 'test-api-key']);

        $client->request('POST', '/api/send-async', content: json_encode([]));

        self::assertResponseIsSuccessful();

        /** @var InMemoryTransport $transport */
        $transport = self::getContainer()->get('messenger.transport.async');
        $sent = $transport->getSent();
        self::assertSame('No message', $sent[0]->getMessage()->getContent());
    }
}
