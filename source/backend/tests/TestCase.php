<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $configuration = $app['config'];
        $this->assertSame('mysql', $configuration->get('database.default'));
        $this->assertSame('eventhub_testing', $configuration->get('database.connections.mysql.database'));
        $this->assertEmpty($configuration->get('database.connections.mysql.url'));
        $configuration->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        return $app;
    }
}
