<?php

namespace App\Doctrine\QueryCount;

use App\Service\QueryService;
use Doctrine\DBAL\Driver\Connection as ConnectionInterface;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Driver\Statement as DriverStatement;

final class CountingConnection extends AbstractConnectionMiddleware
{
    public function __construct(ConnectionInterface $connection, private QueryService $queries)
    {
        parent::__construct($connection);
    }

    public function prepare(string $sql): DriverStatement
    {
        return new CountingStatement(parent::prepare($sql), $this->queries, $sql);
    }

    public function query(string $sql): Result
    {
        $start = hrtime(true);
        try {
            return parent::query($sql);
        } finally {
            $this->queries->record((hrtime(true) - $start) / 1e6, $sql);
        }
    }

    public function exec(string $sql): int
    {
        $start = hrtime(true);
        try {
            return parent::exec($sql);
        } finally {
            $this->queries->record((hrtime(true) - $start) / 1e6, $sql);
        }
    }
}
