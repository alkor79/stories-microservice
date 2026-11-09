<?php

namespace App\MessageHandler;

use App\Controller\UpdateController as ControllerUpdateController;
use App\Message\ChangeMediaPathMessage;
use App\Service\StoryUserService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Psr\Log\LoggerInterface;


#[AsMessageHandler]
class ChangeMediaPathHandler{

    public function __construct( private StoryUserService $userService, private LoggerInterface $log)
    {
        $this->userService = $userService;
        $this->log = $log;
    }

    public function __invoke(ChangeMediaPathMessage $message)
    {
        
        $oldPath = $message->getOldPath();
        $newPath = $message->getNewPath();
        $this->userService->updatePath($oldPath,$newPath);
    }
}  