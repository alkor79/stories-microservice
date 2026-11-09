<?php

namespace App\Tests\Message;

use App\Message\ChangeMediaPathMessage;
use PHPUnit\Framework\TestCase;

final class ChangeMediaPathMessageTest extends TestCase
{
    public function testExposesOldAndNewPath(): void
    {
        $message = new ChangeMediaPathMessage('/old.jpg', '/new.jpg');

        self::assertSame('/old.jpg', $message->getOldPath());
        self::assertSame('/new.jpg', $message->getNewPath());
    }
}
