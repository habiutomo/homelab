<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        $testDatabase = env('DB_TEST_DATABASE', 'load_balancing_lab_test');

        if ($testDatabase === env('DB_DATABASE')) {
            throw new RuntimeException('DB_TEST_DATABASE must be different from DB_DATABASE to protect the main database.');
        }

        $app['config']->set('database.default', 'mysql');
        $app['config']->set('database.connections.mysql.database', $testDatabase);

        return $app;
    }
}
