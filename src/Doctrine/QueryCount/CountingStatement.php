<?php

namespace App\Doctrine\QueryCount;

use App\Service\QueryService;
use Doctrine\DBAL\Driver\Middleware\AbstractStatementMiddleware;
use Doctrine\DBAL\Driver\Statement as StatementInterface;
use Doctrine\DBAL\Driver\Result;

final class CountingStatement extends AbstractStatementMiddleware
{
    public function __construct(
        StatementInterface $statement,
        private QueryService $queries,
        private string $sql,
    ) {
        parent::__construct($statement);
    }

    public function execute($params = null): Result
    {
        $start = hrtime(true);
        error_log("execute");
        try {
            return parent::execute($params);
        } finally {
            $this->queries->record((hrtime(true) - $start) / 1e6, $this->sql);
        }
    }
}
