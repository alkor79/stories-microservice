<?php

namespace App\MessageHandler;

use App\Message\AsyncMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class AsyncMessageHandler
{
    public function __invoke(AsyncMessage $message)
    {
        // Process your async message here
        echo 'Received async message: '.$message->getContent()."\n";
    }
}