<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Keep the landing page fallback cache in memory, so tests never write
        // into (or read from) the developer's storage/framework/cache.
        config(['cache.landing_fallback_store' => 'array']);
    }
}
