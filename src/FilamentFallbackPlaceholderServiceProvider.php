<?php

namespace Mmoollllee\FilamentFallbackPlaceholder;

use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\ServiceProvider;

final class FilamentFallbackPlaceholderServiceProvider extends ServiceProvider
{
    public const ASSET_PACKAGE = 'mmoollllee/filament-fallback-placeholder';

    public function boot(): void
    {
        FallbackPlaceholder::register();

        // On every panel page: any form may hold a marked field.
        FilamentAsset::register([
            Js::make('fallback-placeholder', __DIR__.'/../resources/js/fallback-placeholder.js'),
        ], package: self::ASSET_PACKAGE);
    }
}
