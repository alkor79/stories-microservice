<?php

namespace App\Message;

class ChangeMediaPathMessage
{
    public function __construct(
        private string $oldPath,
        private string $newPath
    ) {
    }

    public function getOldPath(): string
    {
        return $this->oldPath;
    }
    
    public function getNewPath(): string
    {
        return $this->newPath;
    }

}