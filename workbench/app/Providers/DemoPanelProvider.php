<?php

namespace Workbench\App\Providers;

use Closure;
use CodeWithKyrian\FilamentDateRange\Forms\Components\DateRangePicker;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Mmoollllee\FilamentFallbackPlaceholder\FallbackPlaceholder;
use Workbench\App\Filament\Pages\Demo;

/** A panel without a login: it only shows the demo page. */
class DemoPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        // The macro from the README for a field with a placeholder of its own kind, as an app registers it.
        DateRangePicker::macro('fallbackPlaceholder', function (string|Closure|null $value): DateRangePicker {
            /** @var DateRangePicker $this */
            return $this
                ->startPlaceholder($value)
                ->extraInputAttributes(
                    FallbackPlaceholder::mark($value, fn (DateRangePicker $component): ?string => $component->getStartPlaceholder()),
                    merge: true,
                );
        });
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('demo')
            ->path('/')
            ->pages([Demo::class])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ]);
    }
}
