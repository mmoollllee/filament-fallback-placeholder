<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Loaded after Livewire has started</title>
    </head>
    <body>
        @livewire(\Workbench\App\Livewire\FollowingField::class, ['form' => 'first'])
        @livewire(\Workbench\App\Livewire\FollowingField::class, ['form' => 'second'])
        @livewire(\Workbench\App\Livewire\Around::class)

        {{-- As a bundle that loads late: Livewire announced itself long before. --}}
        <script>
            document.addEventListener('livewire:initialized', () => {
                import(@js(\Filament\Support\Facades\FilamentAsset::getScriptSrc('fallback-placeholder', \Mmoollllee\FilamentFallbackPlaceholder\FilamentFallbackPlaceholderServiceProvider::ASSET_PACKAGE)))
                    .then(() => { window.isScriptLoaded = true })
            })
        </script>
    </body>
</html>
