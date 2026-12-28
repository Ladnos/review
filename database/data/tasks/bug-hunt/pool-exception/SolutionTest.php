<?php

declare(strict_types=1);

use Illuminate\Http\Client\Factory;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/solution.php';

final class SolutionTest extends TestCase
{
    public function test_timeout_of_one_service_does_not_break_the_other(): void
    {
        $http = new Factory;
        $http->fake(['rating.test/*' => $http->response(['score' => 4.8]), 'risk.test/*' => $http->failedConnection()]);

        $this->assertSame(['rating' => 4.8, 'risk' => null], externalData($http, 1));
    }

    public function test_error_status_gives_null(): void
    {
        $http = new Factory;
        $http->fake(['rating.test/*' => $http->response(['score' => 4.8]), 'risk.test/*' => $http->response('', 503)]);

        $this->assertSame(['rating' => 4.8, 'risk' => null], externalData($http, 1));
    }
}
