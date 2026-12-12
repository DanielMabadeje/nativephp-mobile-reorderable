<?php

namespace DanielMabadeje\NativephpMobileReorderable;

use Illuminate\Support\ServiceProvider;

class ReorderableServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // NativePHP registers components from nativephp.json.
        // Elements, Blade components, renderer source, and component events are
        // compiled into the generated iOS/Android app during native:run/build.
    }
}
