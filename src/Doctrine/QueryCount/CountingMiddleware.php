<?php

namespace App\Doctrine\QueryCount;

use App\Service\QueryService;
use Doctrine\DBAL\Driver as DriverInterface;
use Doctrine\DBAL\Driver\Middleware as MiddlewareInterface;


final class CountingMiddleware implements MiddlewareInterface
{
    public function __construct(private QueryService $queries) {}

    public function wrap(DriverInterface $driver): DriverInterface
    {
        error_log("Wrapper");
        return new CountingDriver($driver, $this->queries);
    }
}