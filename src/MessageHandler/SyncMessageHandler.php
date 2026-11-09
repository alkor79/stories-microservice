<?php

namespace App\MessageHandler;

use App\Message\SyncMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class SyncMessageHandler
{
    public function __invoke(SyncMessage $message)
    {
        // Process your sync message here
        echo 'Received sync message: '.$message->getContent()."\n";
    }
}