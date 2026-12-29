<?php

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\ModalTableSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentAsset;
use Mmoollllee\FilamentFallbackPlaceholder\FallbackPlaceholder;
use Mmoollllee\FilamentFallbackPlaceholder\FilamentFallbackPlaceholderServiceProvider;
use Workbench\App\Filament\Pages\Demo;

/*
 * `fallbackPlaceholder()` shows the value that applies while a field is empty. The mark on
 * the input tells it from an example or a hint: only what is marked is taken over with the
 * right arrow key (tests/Browser/FallbackPlaceholderTest.php).
 */

/**
 * The fields of a form that holds `$state`, by their state path.
 *
 * @param  array<Field>  $fields
 * @param  array<string, mixed>  $state
 * @return array<string, Field>
 */
function fieldsOfForm(array $fields, array $state = []): array
{
    $schema = Schema::make(app(Demo::class))->components($fields);
    $schema->rawState($state);

    return $schema->getFlatFields();
}

function isMarkedAsFallback(Field $field): bool
{
    return str_contains($field->toHtml(), FallbackPlaceholder::ATTRIBUTE);
}

dataset('fields with an input', [
    'text' => [fn () => TextInput::make('field')],
    'number' => [fn () => TextInput::make('field')->numeric()],
    'textarea' => [fn () => Textarea::make('field')],
    'color' => [fn () => ColorPicker::make('field')],
    'date' => [fn () => DateTimePicker::make('field')],
]);

it('shows the value that applies as the placeholder and marks the input', function (Field $field) {
    ['field' => $field] = fieldsOfForm([$field->fallbackPlaceholder('12')]);

    expect($field->getPlaceholder())->toBe('12')
        ->and($field->toHtml())->toContain('placeholder="12"')
        ->and(isMarkedAsFallback($field))->toBeTrue();
})->with('fields with an input');

it('does not mark an example or a hint', function (Field $field) {
    ['field' => $field] = fieldsOfForm([$field->placeholder('e.g. 12')]);

    expect($field->toHtml())->toContain('placeholder="e.g. 12"')
        ->and(isMarkedAsFallback($field))->toBeFalse();
})->with('fields with an input');

it('does not mark a field nothing applies to while it is empty', function (?string $value) {
    ['field' => $field] = fieldsOfForm([TextInput::make('field')->fallbackPlaceholder(fn (): ?string => $value)]);

    expect(isMarkedAsFallback($field))->toBeFalse();
})->with(['none' => null, 'an empty text' => '']);

it('marks the input only while the field shows the value that applies', function (Closure $configure, ?string $placeholder, bool $isMarked) {
    ['field' => $field] = fieldsOfForm([TextInput::make('field')->fallbackPlaceholder('14')]);

    // It showed the value before: what is set later decides.
    expect(isMarkedAsFallback($field))->toBeTrue();

    $configure($field);

    expect($field->getPlaceholder())->toBe($placeholder)
        ->and(isMarkedAsFallback($field))->toBe($isMarked);
})->with([
    'an example set later' => [fn (TextInput $field) => $field->placeholder('e.g. 12'), 'e.g. 12', false],
    'an example that reads like the value' => [fn (TextInput $field) => $field->placeholder('14'), '14', false],
    // What the field showed before stays: here the value of the call before.
    'a later call without a value' => [fn (TextInput $field) => $field->fallbackPlaceholder(null), '14', true],
    'another value that applies' => [fn (TextInput $field) => $field->fallbackPlaceholder('30'), '30', true],
]);

it('marks the input for a value that differs each time it is asked for', function () {
    $asked = 0;
    ['field' => $field] = fieldsOfForm([
        TextInput::make('field')->fallbackPlaceholder(function () use (&$asked): string {
            return 'No. '.++$asked;
        }),
    ]);

    expect($field->toHtml())->toContain('placeholder="No. 1"', FallbackPlaceholder::ATTRIBUTE);
});

it('marks the input for a value that is a number', function () {
    ['field' => $field] = fieldsOfForm([TextInput::make('field')->numeric()->fallbackPlaceholder(fn (): int => 14)]);

    expect($field->toHtml())->toContain('placeholder="14"')
        ->and(isMarkedAsFallback($field))->toBeTrue();
});

it('keeps the attributes the input has already', function () {
    ['field' => $field] = fieldsOfForm([
        TextInput::make('field')->extraInputAttributes(['data-own' => 'yes'])->fallbackPlaceholder('12'),
    ]);

    expect($field->toHtml())->toContain('data-own="yes"')
        ->and(isMarkedAsFallback($field))->toBeTrue();
});

it('asks each row of a repeater for itself', function () {
    $fields = fieldsOfForm([
        Repeater::make('rows')->schema([
            TextInput::make('source'),
            TextInput::make('example'),
            TextInput::make('hint'),
            TextInput::make('field')
                ->placeholder(fn (Get $get): ?string => $get('hint'))
                ->fallbackPlaceholder(fn (Get $get): ?string => $get('source'), example: fn (Get $get): ?string => $get('example')),
        ]),
    ], ['rows' => [
        'a' => ['source' => 'Inherited', 'example' => null, 'hint' => null],
        'b' => ['source' => null, 'example' => 'e.g. Sample', 'hint' => null],
        'c' => ['source' => null, 'example' => null, 'hint' => 'A hint'],
        // The field the macro was called on answers for the row that was set up last.
        'd' => ['source' => null, 'example' => null, 'hint' => null],
    ]]);

    expect($fields['rows.a.field']->toHtml())->toContain('placeholder="Inherited"')
        ->and(isMarkedAsFallback($fields['rows.a.field']))->toBeTrue()
        ->and($fields['rows.b.field']->toHtml())->toContain('placeholder="e.g. Sample"')
        ->and(isMarkedAsFallback($fields['rows.b.field']))->toBeFalse()
        ->and($fields['rows.c.field']->toHtml())->toContain('placeholder="A hint"')
        ->and(isMarkedAsFallback($fields['rows.c.field']))->toBeFalse()
        ->and($fields['rows.d.field']->getPlaceholder())->toBeNull()
        ->and(isMarkedAsFallback($fields['rows.d.field']))->toBeFalse();
});

it('shows an example without a mark while no value applies', function (?string $value, ?string $example, ?string $placeholder, bool $isMarked) {
    ['field' => $field] = fieldsOfForm([TextInput::make('field')->fallbackPlaceholder(fn (): ?string => $value, example: $example)]);

    expect($field->getPlaceholder())->toBe($placeholder)
        ->and(isMarkedAsFallback($field))->toBe($isMarked);
})->with([
    'no value' => [null, 'e.g. 12', 'e.g. 12', false],
    'an empty value' => ['', 'e.g. 12', 'e.g. 12', false],
    'a value' => ['14', 'e.g. 12', '14', true],
    'neither a value nor an example' => [null, null, null, false],
]);

it('only shows the value where no input holds the one of the field', function (Field $field) {
    ['field' => $field] = fieldsOfForm([$field->fallbackPlaceholder('Inherited')]);

    expect($field->toHtml())->toContain('Inherited')
        ->and(isMarkedAsFallback($field))->toBeFalse();
})->with([
    'select' => [fn () => Select::make('field')->options(['a' => 'Option A'])->native(false)],
    'Markdown editor' => [fn () => MarkdownEditor::make('field')],
    // Its input is empty although tags are set, and holds the next one.
    'tags' => [fn () => TagsInput::make('field')],
]);

it('keeps the hint of the field while no value applies and no example is given', function (Closure $field, string $hint) {
    ['field' => $field] = fieldsOfForm([$field()->fallbackPlaceholder(fn (): ?string => null)]);

    expect($field->getPlaceholder())->toBe(__($hint))
        ->and($field->toHtml())->toContain(__($hint))
        ->and(isMarkedAsFallback($field))->toBeFalse();
})->with([
    'the one of a select' => [fn () => Select::make('field')->options(['a' => 'Option A'])->native(false), 'filament-forms::components.select.placeholder'],
    'the one of a tags input' => [fn () => TagsInput::make('field'), 'filament-forms::components.tags_input.placeholder'],
    'a placeholder set before' => [fn () => TextInput::make('field')->placeholder('e.g. 12'), 'e.g. 12'],
]);

it('shows the example in place of the hint of the field, as long as there is one', function (?string $example, string $placeholder) {
    ['field' => $field] = fieldsOfForm([
        TextInput::make('field')->placeholder('A hint')->fallbackPlaceholder(fn (): ?string => null, example: fn (): ?string => $example),
    ]);

    expect($field->getPlaceholder())->toBe($placeholder);
})->with([
    'an example' => ['e.g. 12', 'e.g. 12'],
    'none this time' => [null, 'A hint'],
]);

it('fails on a field without a placeholder as placeholder() itself does', function () {
    expect(fn () => Checkbox::make('field')->placeholder('14'))->toThrow(BadMethodCallException::class)
        ->and(fn () => Checkbox::make('field')->fallbackPlaceholder('14'))->toThrow(BadMethodCallException::class);
});

it('sets the placeholder of a field that takes no attributes for an input', function () {
    expect(ModalTableSelect::make('field')->fallbackPlaceholder('Inherited')->getPlaceholder())->toBe('Inherited');
});

it('marks the input of a field that shows the value in a way of its own', function (?string $value, bool $isMarked) {
    // As a date range picker does, with a placeholder for each of its two inputs.
    ['field' => $field] = fieldsOfForm([
        TextInput::make('field')->extraInputAttributes(FallbackPlaceholder::mark(fn (): ?string => $value), merge: true),
    ]);

    expect(isMarkedAsFallback($field))->toBe($isMarked);
})->with([
    'a value that applies' => ['2026-12-24', true],
    'none' => [null, false],
]);

it('marks such a field only while it shows the value, once it is told what the field shows', function (Closure $configure, bool $isMarked) {
    ['field' => $field] = fieldsOfForm([
        $configure(TextInput::make('field')->placeholder('24.12.2026'))->extraInputAttributes(
            FallbackPlaceholder::mark(fn (): string => '24.12.2026', fn (TextInput $component): ?string => $component->getPlaceholder()),
            merge: true,
        ),
    ]);

    expect(isMarkedAsFallback($field))->toBe($isMarked);
})->with([
    'the value' => [fn (TextInput $field) => $field, true],
    'a hint set later' => [fn (TextInput $field) => $field->placeholder('DD.MM.YYYY'), false],
]);

it('compares a value that is a number with the text the field shows', function () {
    ['field' => $field] = fieldsOfForm([
        TextInput::make('field')->placeholder('14')->extraInputAttributes(
            FallbackPlaceholder::mark(fn (): int => 14, fn (TextInput $component): ?string => $component->getPlaceholder()),
            merge: true,
        ),
    ]);

    expect(isMarkedAsFallback($field))->toBeTrue();
});

it('loads the script for the arrow key on every panel page', function () {
    $scripts = collect(FilamentAsset::getScripts([FilamentFallbackPlaceholderServiceProvider::ASSET_PACKAGE]))
        ->keyBy(fn ($script): string => $script->getId());

    expect($scripts)->toHaveKey('fallback-placeholder')
        ->and($scripts['fallback-placeholder']->isLoadedOnRequest())->toBeFalse()
        ->and($scripts['fallback-placeholder']->getPath())->toBeFile();

    $this->get('/demo')->assertOk()->assertSee(FilamentAsset::getScriptSrc('fallback-placeholder', FilamentFallbackPlaceholderServiceProvider::ASSET_PACKAGE), false);
});
