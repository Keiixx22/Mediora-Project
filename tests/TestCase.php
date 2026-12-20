<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    // Run migrations and seeders directly. This project doesn't use Mockery.
    public $mockConsoleOutput = false;
}
