<?php

namespace App\Tests\Serializer;

use App\Message\ChangeMediaPathMessage;
use App\Serializer\JsonMessageSerializer;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Messenger\Envelope;

final class JsonMessageSerializerTest extends TestCase
{
    private JsonMessageSerializer $serializer;

    protected function setUp(): void
    {
        $this->serializer = new JsonMessageSerializer(new NullLogger());
    }

    public function testDecodeBuildsChangeMediaPathMessageFromBody(): void
    {
        $envelope = $this->serializer->decode([
            'body' => json_encode(['oldpath' => '/old.jpg', 'newpath' => '/new.jpg']),
        ]);

        $message = $envelope->getMessage();
        self::assertInstanceOf(ChangeMediaPathMessage::class, $message);
        self::assertSame('/old.jpg', $message->getOldPath());
        self::assertSame('/new.jpg', $message->getNewPath());
    }

    public function testDecodeThrowsWhenOldPathIsMissing(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->serializer->decode([
            'body' => json_encode(['newpath' => '/new.jpg']),
        ]);
    }

    public function testDecodeThrowsWhenNewPathIsMissing(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->serializer->decode([
            'body' => json_encode(['oldpath' => '/old.jpg']),
        ]);
    }

    public function testDecodeThrowsWhenBodyIsMissing(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->serializer->decode([]);
    }

    public function testEncodeSerializesChangeMediaPathMessage(): void
    {
        $envelope = new Envelope(new ChangeMediaPathMessage('/old.jpg', '/new.jpg'));

        $encoded = $this->serializer->encode($envelope);

        self::assertSame(
            ['oldpath' => '/old.jpg', 'newpath' => '/new.jpg'],
            json_decode($encoded['body'], true)
        );
        self::assertSame([], $encoded['headers']);
    }

    public function testEncodeThrowsForUnsupportedMessageType(): void
    {
        $envelope = new Envelope(new \stdClass());

        $this->expectException(\InvalidArgumentException::class);

        $this->serializer->encode($envelope);
    }
}
