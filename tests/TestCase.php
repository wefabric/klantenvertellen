<?php

namespace Wefabric\Klantenvertellen\Tests;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use Wefabric\Klantenvertellen\KlantenvertellenServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Config;

class TestCase extends PHPUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $app = Container::getInstance();
        $app->bind('config', function () {
            return new \Illuminate\Config\Repository([
                'klantenvertellen' => [
                    'hash' => 'test_hash',
                    'cache_duration' => 1440,
                ]
            ]);
        });

        $app->bind('log', function() {
            $logger = $this->getMockBuilder(\Illuminate\Log\Logger::class)
                ->disableOriginalConstructor()
                ->getMock();
            return $logger;
        });
        
        Facade::setFacadeApplication($app);
    }
}
