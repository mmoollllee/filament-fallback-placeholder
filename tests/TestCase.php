<?php

namespace Mmoollllee\FilamentFallbackPlaceholder\Tests;

use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use WithWorkbench;

    /**
     * Filament, Livewire and Blade Icons register themselves as in an app.
     *
     * @var bool
     */
    protected $enablesPackageDiscoveries = true;
}
