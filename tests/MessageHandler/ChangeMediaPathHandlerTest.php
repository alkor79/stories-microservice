<?php

namespace App\Tests\MessageHandler;

use App\Message\ChangeMediaPathMessage;
use App\MessageHandler\ChangeMediaPathHandler;
use App\Service\StoryUserService;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class ChangeMediaPathHandlerTest extends TestCase
{
    public function testInvokeDelegatesToStoryUserServiceWithMessagePaths(): void
    {
        $userService = $this->createMock(StoryUserService::class);
        $userService->expects(self::once())
            ->method('updatePath')
            ->with('/old.jpg', '/new.jpg');

        $handler = new ChangeMediaPathHandler($userService, new NullLogger());

        $handler(new ChangeMediaPathMessage('/old.jpg', '/new.jpg'));
    }
}
