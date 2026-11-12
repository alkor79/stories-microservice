<?php

namespace App\Doctrine\QueryCount;

use App\Service\QueryService;
use Doctrine\DBAL\Driver as DriverInterface;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use App\Doctrine\QueryCount\CountingConnection;
use Doctrine\DBAL\Driver\Connection as DriverConnection;

final class CountingDriver extends AbstractDriverMiddleware
{
    public function __construct(DriverInterface $driver, private QueryService $queries)
    {
        parent::__construct($driver);
    }

    public function connect(#[\SensitiveParameter] array $params): DriverConnection
    {
        error_log('CountingDriver::connect');
        return new CountingConnection(parent::connect($params), $this->queries);
    }
}