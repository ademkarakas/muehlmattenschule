<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Initialisiert jeden Testfall ohne Abhängigkeit von einem vorab gebauten Vite-Manifest.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }
}
