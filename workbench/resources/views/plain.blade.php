<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Without Livewire</title>
    </head>
    <body>
        <input id="field" data-fallback-placeholder placeholder="Inherited">

        {{-- As a bundle does on a page without Livewire: imported for its effect. --}}
        <script type="module" src="{{ \Filament\Support\Facades\FilamentAsset::getScriptSrc('fallback-placeholder', \Mmoollllee\FilamentFallbackPlaceholder\FilamentFallbackPlaceholderServiceProvider::ASSET_PACKAGE) }}"></script>
    </body>
</html>
