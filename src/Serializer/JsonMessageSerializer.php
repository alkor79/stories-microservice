<?php
namespace App\Serializer;

use App\Message\ChangeMediaPathMessage;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;
use Psr\Log\LoggerInterface;

class JsonMessageSerializer implements SerializerInterface
{
     private LoggerInterface $logger;

    // 2. Injectăm logger-ul prin constructor
    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function decode(array $encodedEnvelope): Envelope
    {
        $body = $encodedEnvelope['body'] ?? '';
        $data = json_decode($body, true);
        
        $this->logger->info('Messenger incoming message raw body', [
            'body' => $body
        ]);
        if (!isset($data['oldpath'], $data['newpath'])) {
            throw new \InvalidArgumentException('Missing required fields: oldpath, newpath');
        }

        $message = new ChangeMediaPathMessage($data['oldpath'], $data['newpath']);

        return new Envelope($message);
    }

    public function encode(Envelope $envelope): array
    {
        // This method is used when *sending* messages from Symfony to RabbitMQ.
        // If you only consume, you can leave it simple, but it must return an array.
        $message = $envelope->getMessage();

        if (!$message instanceof ChangeMediaPathMessage) {
            throw new \InvalidArgumentException('Unsupported message class');
        }

        return [
            'body' => json_encode([
                'oldpath' => $message->getOldPath(),
                'newpath' => $message->getNewPath(),
            ]),
            'headers' => [],
        ];
    }
}
?>