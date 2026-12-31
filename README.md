# Filament Fallback Placeholder

`->fallbackPlaceholder($value)` for every [Filament](https://filamentphp.com) form field that has a placeholder. It shows the value that applies while the field is empty, a default or an inherited one, and the right arrow key takes it over as input.

```php
TextInput::make('invoice_recipient')
    ->fallbackPlaceholder(fn (Get $get): ?string => $get('company')),

TextInput::make('payment_terms')
    ->numeric()
    ->fallbackPlaceholder('14'),
```

An empty field then means: this value applies. Whoever wants another one presses the right arrow key and edits what is there, or just types.

## Requirements

- PHP 8.2+
- Filament 5 (`filament/forms`)
- Livewire 4.0.2 or later. The two releases before it report an answer before the page shows it, and the key would take over an outdated value: the package conflicts with them.

## Installation

```bash
composer require mmoollllee/filament-fallback-placeholder
php artisan filament:assets
```

The service provider is discovered by Laravel. It registers the macro and a small script that Filament loads on every panel page. There is nothing to configure.

## The rules

`fallbackPlaceholder()` takes the place of `->default($value)`. A default is written into the field once and stays there, whatever becomes of its source. A fallback placeholder is not stored at all.

1. **Save the field empty and resolve the value where it is used.** The field stays `null` in the database, and the code that reads it falls back: `$customer->invoice_recipient ?? $customer->company`. A later change of the source still gets there, and the next time the form opens, the placeholder shows what applies then.
2. **Never show the field's own stored value.** The placeholder names what applies *without* an entry of one's own. Once a stored value is deleted, the inherited value or the default appears in its place at once.
3. **Write the value as somebody would type it into the field.** The right arrow key takes it over as it stands: `14`, not `14 days`, a date in the format the field reads, and for a select the label of the option.
4. **Examples and hints stay a plain `placeholder()`.** `->placeholder('e.g. DE123456789')` is no value that applies. It is not marked, and the right arrow key leaves it alone. A `placeholder()` set after `fallbackPlaceholder()` makes the field an example again: the text is replaced, and the mark goes with it.

    A field may have both. The example shows while no value applies, a company that is not named yet, say. Without an example the field keeps what it showed before `fallbackPlaceholder()` was called: a `placeholder()` set earlier, or its own hint, as the "Select an option" of a select.

    ```php
    TextInput::make('invoice_recipient')
        ->fallbackPlaceholder(fn (Get $get): ?string => $get('company'), example: 'e.g. Accounts payable'),
    ```

5. **A select needs `native(false)`.** The browser's own select shows a placeholder like a chosen option and lists it as another one.
6. **A select whose placeholder follows another field needs a `key()` on the section around it.** Filament hands the placeholder to the select once, when it is set up in the browser. A key that changes with the other field sets it up anew. The same goes for the other fields Filament sets up once: a date picker with `native(false)`, a Markdown editor, a rich editor and a file upload.

    ```php
    Select::make('default_carrier')
        ->options($carriers)
        ->live(),

    Section::make('Shipping')
        ->key(fn (Get $get): string => 'shipping-'.$get('default_carrier'), isInheritable: false)
        ->schema([
            Select::make('carrier')
                ->options($carriers)
                ->native(false)
                ->fallbackPlaceholder(fn (Get $get): ?string => $carriers[$get('default_carrier')] ?? null),
        ]),
    ```

7. **A field that a placeholder depends on has to report its change, a text field with `->live(onBlur: true)`.** That tells the server once the field is left. A select does it with `->live()`. Without either, the placeholder shows the old value until the next request.

    ```php
    TextInput::make('company')
        ->live(onBlur: true),

    TextInput::make('invoice_recipient')
        ->fallbackPlaceholder(fn (Get $get): ?string => $get('company')),
    ```

## The right arrow key

In an empty field with a fallback placeholder, the right arrow key writes the placeholder into the field, with the cursor behind it. Livewire, Alpine and anything else that listens get an `input` event, as if it had been typed.

Everywhere else the key does what it always does:

- in a field that holds something, where it moves the cursor,
- in a field that cannot be edited,
- at a plain `placeholder()`,
- together with Shift, Alt, Control or Meta,
- while an input method is composing,
- when a component around the field has taken the key already.

If the placeholder follows another field and Livewire still waits for the answer about that one, the placeholder on screen could be outdated. The script then waits for the answer and takes over what applies after it, unless the field holds something or has lost the focus by then. That holds from the moment the other field reports its change: Livewire collects changes for a few milliseconds before it sends them, and holds one back while another request of the component is on its way. The script waits only for the Livewire component the field belongs to, not for a component around it, and for everything that is unsent or on its way there. Should Livewire never send a change, the key takes nothing over in that component until the page is loaded anew. A request that fails or is cancelled brings no answer: nothing is taken over then, and the next press of the key takes what the field shows.

## Which fields are marked

The macro is registered on `Filament\Forms\Components\Field` and sets the placeholder on every field that has one. It marks the input with `data-fallback-placeholder`, as long as the value is not empty and the field still shows it. The script only looks at marked inputs.

| Field | Placeholder | Right arrow key |
|---|---|---|
| `TextInput` (text, e-mail, number, …), `Textarea`, `ColorPicker` | yes | yes |
| `Select` with `native(false)` | yes, the label that applies | no, it has no text to edit |
| `DateTimePicker` | yes, with `native(false)` | no: the browser's own date field shows no placeholder, Filament's picker cannot be typed into |
| `TagsInput` | yes | no: its input holds the next tag, not the field's value |
| `MarkdownEditor`, `ModalTableSelect` | yes | no, they have no input to mark |
| `FileUpload`, `RichEditor` | yes | no, they have no text input |
| `OneTimeCodeInput` | no, Filament does not render it | no |

A field without `placeholder()`, a checkbox for example, has no `fallbackPlaceholder()` either: the call fails as `placeholder()` itself would.

Attributes for the input that are set after `fallbackPlaceholder()` need `merge: true`, as in `->extraInputAttributes(['data-own' => 'yes'], merge: true)`. Without it Filament replaces every attribute set before, the mark included.

## Fields with a placeholder of their own kind

`FallbackPlaceholder::mark($value)` returns the mark for a field that shows the value in another way than `placeholder()`. It goes to `extraInputAttributes()` and marks the input as long as `$value` is not empty.

Its second argument tells what the field shows in that place. The mark then holds only while that is the value, so a hint set later is an example again. `mark()` compares the two as text: it cannot tell a hint that reads like the value from the value.

The `DateRangePicker` of [filament-date-range](https://github.com/CodeWithKyrian/filament-date-range) has a placeholder for each of its two inputs. An app that uses it registers a macro of its own, in the `boot()` method of a service provider. A macro on a field class takes precedence over the one on `Field`:

```php
use Closure;
use CodeWithKyrian\FilamentDateRange\Forms\Components\DateRangePicker;
use Mmoollllee\FilamentFallbackPlaceholder\FallbackPlaceholder;

// A single day: the inputs of a period each need a placeholder of their own.
DateRangePicker::macro('fallbackPlaceholder', function (string|Closure|null $value): DateRangePicker {
    /** @var DateRangePicker $this */
    return $this
        ->startPlaceholder($value)
        ->extraInputAttributes(
            FallbackPlaceholder::mark($value, fn (DateRangePicker $component): ?string => $component->getStartPlaceholder()),
            merge: true,
        );
});
```

This macro takes the value only: a field that needs an `example` as well gets it as a second parameter of the macro, which returns it from the placeholder while the value is empty.

It needs a `DateRangePicker` that takes `extraInputAttributes()` for its inputs. If it reads them and its placeholders only when it is first set up, as a select does, a placeholder that follows another field needs the `key()` from rule 6 here too.

The demo page (see [Development](#development)) shows this macro with the fork [mmoollllee/filament-date-range](https://github.com/mmoollllee/filament-date-range). Its inputs take the attributes, and their placeholder and the mark follow every update, so the day there needs no `key()`.

## Outside of a panel

The script is one file without imports and without a build step. A page that renders `@filamentScripts` loads it already. Any other bundle imports it for its effect:

```js
import '../../vendor/mmoollllee/filament-fallback-placeholder/resources/js/fallback-placeholder.js'
```

It works with and without Livewire on the page, whether Livewire starts before or after it, and registers itself only once when a page loads it both ways. It knows of a Livewire change or request from the moment it is loaded: for one that was on its way before, it does not wait. An input needs nothing but the mark and a placeholder:

```html
<input data-fallback-placeholder placeholder="Blautal Bau GmbH">
```

## PHPStan

Larastan knows the macros of Laravel's `Macroable`, not those of Filament's. The package ships a stub that declares `fallbackPlaceholder()` on `Field` and tells PHPStan what `$this` is inside a macro of a Filament class. With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) it is loaded by itself, otherwise include it:

```neon
includes:
    - vendor/mmoollllee/filament-fallback-placeholder/extension.neon
```

## Development

```bash
composer install
npm install                 # Playwright, for the browser tests
npx playwright install      # …and the browsers it drives
composer serve              # builds the workbench and serves it
```

Open http://localhost:8000/demo: a panel without a login, with one page of fields that take the key (text, e-mail, number, several lines, color), selects, a field that follows another one, a date picker with a placeholder of its own kind, and an example.

The date picker is a development dependency, taken from the `main` branch of the fork on GitHub. An app that requires this package does not get it.

```bash
composer test                                   # all tests, the browser tests in Chromium
vendor/bin/pest --testsuite=Feature             # without a browser, as in the CI
vendor/bin/pest tests/Browser --browser safari  # WebKit
vendor/bin/pest tests/Browser --browser firefox
composer analyse                                # PHPStan
composer format                                 # Pint
```

## License

MIT, see [LICENSE.md](LICENSE.md).
