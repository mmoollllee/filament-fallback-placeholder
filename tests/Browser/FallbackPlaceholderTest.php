<?php

/**
 * An empty field shows the value that applies as its placeholder: a default or an inherited one
 * (`fallbackPlaceholder()`). The right arrow key takes it over. An example stays an example, and
 * in every other case the key does what it always does.
 */

use Illuminate\Support\Facades\Artisan;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Playwright\Playwright;

beforeEach(function (): void {
    Playwright::setTimeout(15000);

    // The script as it is now, where the pages load it from.
    Artisan::call('filament:assets');
});

/** Waits until `$condition`, a JavaScript expression, holds on the page. */
function waitUntil(AwaitableWebpage $page, string $condition): void
{
    foreach (range(1, 200) as $attempt) {
        if ($page->script($condition) === true) {
            return;
        }

        $page->wait(0.05);
    }

    throw new RuntimeException('Waited 10 seconds in vain for: '.$condition);
}

/** Focuses the field and notes what becomes of each key and how often the field reports an input. */
function watchField(AwaitableWebpage $page, string $selector): void
{
    $page->script(<<<JS
        (() => {
            const field = document.querySelector('{$selector}');

            window.watched = field;
            window.inputs = 0;
            field.addEventListener('input', () => window.inputs++);
            // After every listener on the document.
            window.addEventListener('keydown', (event) => { window.isTaken = event.defaultPrevented; });
            field.focus();
        })()
        JS);
}

/** The demo page with one more field outside of its form, focused and watched. */
function demoPageWithField(string $html): AwaitableWebpage
{
    $page = visit('/demo')->assertSee('Fallback placeholders');
    $page->script('document.body.insertAdjacentHTML("afterbegin", '.json_encode($html).')');
    watchField($page, '#field');

    return $page;
}

/** What the last key did: whether it was taken from the browser, how often the field reported an input, and what it holds. */
function outcomeOfKey(AwaitableWebpage $page): array
{
    return $page->script('({ taken: window.isTaken, inputs: window.inputs, value: window.watched.value })');
}

/** The component of the element at `$selector`, as a JavaScript expression: Livewire hands out its `$wire`. */
function wireOf(string $selector): string
{
    return "window.Livewire.find(document.querySelector('{$selector}').closest('[wire\\\\:id]').getAttribute('wire:id'))";
}

/** What Livewire would send for the field at `$selector`. */
function livewireStateOf(AwaitableWebpage $page, string $selector, string $property): mixed
{
    return $page->script(wireOf($selector).'.'.$property);
}

/** The right arrow key in the watched field, as a JavaScript expression: within the same moment as what stands before it. */
function pressRightArrow(): string
{
    return "window.watched.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true, cancelable: true }))";
}

/** Every answer of the server takes a second from now on, as over a slow connection. */
function slowDownAnswers(AwaitableWebpage $page): void
{
    $page->script('(() => { const send = window.fetch; window.fetch = async (...request) => { await new Promise((go) => setTimeout(go, 1000)); return send(...request); }; })()');
}

it('takes over the placeholder of an empty field, and what is typed next lands behind it', function (string $field, string $state, string $taken, string $typed): void {
    $page = visit('/demo')->assertSee('Fallback placeholders');
    watchField($page, $field);

    $page->keys($field, 'ArrowRight');
    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => $taken]);

    // The field is not empty anymore: from here on the key moves the cursor again.
    $page->keys($field, 'ArrowRight');
    expect(outcomeOfKey($page))->toBe(['taken' => false, 'inputs' => 1, 'value' => $taken]);

    $page->keys($field, str_split($typed));
    expect($page->value($field))->toBe($taken.$typed)
        ->and((string) livewireStateOf($page, $field, $state))->toBe($taken.$typed);

    $page->assertNoJavaScriptErrors();
})->with([
    'text' => ['[id="form.invoice_recipient"]', 'data.invoice_recipient', 'Blautal Bau GmbH', 'x1'],
    // These two know no cursor position a script could set.
    'e-mail' => ['[id="form.email"]', 'data.email', 'billing@example.test', 'x1'],
    'number' => ['[id="form.payment_terms"]', 'data.payment_terms', '14', '5'],
    'several lines' => ['[id="form.address"]', 'data.address', "1 Example Street\nSpringfield", 'x1'],
]);

it('takes over a color, which the picker shows at once', function (): void {
    $page = visit('/demo')->assertSee('Fallback placeholders');
    // Filament loads the color picker after the page: until then nothing takes over what is typed there.
    waitUntil($page, "document.querySelector('[id=\"form.color\"]')?._x_model !== undefined");
    watchField($page, '[id="form.color"]');

    $page->keys('[id="form.color"]', 'ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => '#112233'])
        ->and($page->script("document.querySelector('.fi-fo-color-picker-preview').style.backgroundColor"))->toBe('rgb(17, 34, 51)')
        ->and(livewireStateOf($page, '[id="form.color"]', 'data.color'))->toBe('#112233');

    $page->assertNoJavaScriptErrors();
});

it('shows an example while nothing applies, and leaves the key alone there', function (): void {
    $field = '[id="form.invoice_recipient"]';
    $page = visit('/demo')->assertSee('Fallback placeholders');

    // No company, no recipient to inherit.
    $page->fill('[id="form.company"]', '')->keys('[id="form.company"]', 'Tab');
    waitUntil($page, "document.querySelector('{$field}').placeholder === 'e.g. Accounts payable'");
    watchField($page, $field);
    $page->keys($field, 'ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => false, 'inputs' => 0, 'value' => ''])
        ->and($page->script("[window.watched.hasAttribute('data-fallback-placeholder'), document.querySelector('[id=\"form.company\"]').placeholder]"))->toBe([false, 'e.g. Blautal Bau GmbH']);

    $page->assertNoJavaScriptErrors();
});

it('shows the option that applies now in a select, once the field it follows has changed', function (): void {
    $page = visit('/demo')->assertSee('Fallback placeholders');
    $shown = fn (string $label): string => "[...document.querySelectorAll('.fi-select-input-placeholder')].some((placeholder) => placeholder.textContent.trim() === '{$label}')";
    waitUntil($page, $shown('DHL'));

    // Filament hands a select its placeholder once: the section around it is set up anew.
    $page->select('[id="form.default_carrier"]', 'ups');
    waitUntil($page, $shown('UPS'));

    expect($page->script($shown('DHL')))->toBeFalse();

    // No default carrier, no option that applies: the select names its own hint again.
    $page->select('[id="form.default_carrier"]', '');
    waitUntil($page, $shown('Select an option'));

    $page->assertNoJavaScriptErrors();
});

it('leaves the key alone where there is nothing to take over', function (string $field): void {
    $page = demoPageWithField($field);
    $before = $page->value('#field');

    $page->keys('#field', 'ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => false, 'inputs' => 0, 'value' => $before]);

    $page->assertNoJavaScriptErrors();
})->with([
    'an example' => '<input id="field" placeholder="e.g. Sample">',
    'a value of its own' => '<input id="field" data-fallback-placeholder placeholder="Sample" value="Own value">',
    'a field that cannot be edited' => '<input id="field" data-fallback-placeholder placeholder="Sample" readonly>',
    'a field without a placeholder' => '<input id="field" data-fallback-placeholder>',
    // The browser shows no placeholder here, and the key moves between day, month and year.
    'a date' => '<input id="field" type="date" data-fallback-placeholder placeholder="2026-12-24">',
]);

it('leaves the key alone with a modifier key', function (string $modifier): void {
    $page = demoPageWithField('<input id="field" data-fallback-placeholder placeholder="Sample">');

    $page->keys('#field', $modifier.'+ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => false, 'inputs' => 0, 'value' => '']);
})->with(['Shift', 'Alt', 'Control', 'Meta']);

it('leaves any other key alone', function (string $key): void {
    $page = demoPageWithField('<input id="field" data-fallback-placeholder placeholder="Sample">');

    $page->keys('#field', $key);

    expect(outcomeOfKey($page))->toBe(['taken' => false, 'inputs' => 0, 'value' => '']);
})->with(['ArrowLeft', 'End']);

it('moves the cursor in a field that holds something', function (): void {
    $page = demoPageWithField('<input id="field" data-fallback-placeholder placeholder="Sample" value="Value">');
    $page->script('document.querySelector("#field").setSelectionRange(0, 0)');

    $page->keys('#field', 'ArrowRight');

    expect($page->script('document.querySelector("#field").selectionStart'))->toBe(1);
});

it('leaves a number alone that is not complete yet', function (): void {
    $page = demoPageWithField('<input id="field" type="number" data-fallback-placeholder placeholder="5">');

    // A lone minus sign is on screen, while the field reports no value.
    $page->keys('#field', ['-', 'ArrowRight']);

    expect(outcomeOfKey($page))->toBe(['taken' => false, 'inputs' => 1, 'value' => '']);
});

it('leaves the key to an input method, and to a component that took it before', function (string $event, bool $isTaken): void {
    $page = demoPageWithField('<div onkeydown="event.key === \'ArrowRight\' && this.dataset.takes && event.preventDefault()"><input id="field" data-fallback-placeholder placeholder="Sample"></div>');

    $page->script($event);

    expect(outcomeOfKey($page))->toBe(['taken' => $isTaken, 'inputs' => 0, 'value' => '']);
})->with([
    'an input method composing' => [
        "window.watched.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', isComposing: true, bubbles: true, cancelable: true }))",
        false,
    ],
    'the key that ends a composition in Safari' => [
        "window.watched.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', keyCode: 229, bubbles: true, cancelable: true }))",
        false,
    ],
    'a component around the field' => [
        "window.watched.parentElement.dataset.takes = true; window.watched.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true, cancelable: true }))",
        true,
    ],
]);

it('leaves a key alone that reaches the page outside of any element', function (): void {
    $page = demoPageWithField('<input id="field" data-fallback-placeholder placeholder="Sample">');

    $page->script("document.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true, cancelable: true }))");

    expect(outcomeOfKey($page))->toBe(['taken' => false, 'inputs' => 0, 'value' => '']);

    $page->assertNoJavaScriptErrors();
});

it('registers nothing when the script runs once more', function (): void {
    $page = demoPageWithField('<input id="field" data-fallback-placeholder placeholder="Sample">');

    $page->script(<<<'JS'
        (() => {
            window.registrations = 0;

            for (const [target, method] of [[document, 'addEventListener'], [window.Livewire, 'interceptAction'], [window.Livewire, 'interceptMessage']]) {
                const register = target[method];

                target[method] = (...registration) => { window.registrations++; return register.apply(target, registration); };
            }

            const again = document.createElement('script');

            again.src = document.querySelector('script[src*="fallback-placeholder.js"]').src + '&again';
            again.onload = () => { window.hasRunAgain = true; };
            document.head.append(again);
        })()
        JS);
    waitUntil($page, 'window.hasRunAgain === true');

    expect($page->script('window.registrations'))->toBe(0);
});

it('takes over what applies now, though the answer about the field before is still on its way', function (string $path, string $source, string $field, string $state): void {
    $page = visit($path)->assertPathIs($path);
    waitUntil($page, "document.querySelector('{$field}')?.placeholder === 'Blautal Bau GmbH' && window.fallbackPlaceholderKey === true");
    slowDownAnswers($page);

    // Leaving the field before tells the server, and lands in the field that follows it.
    $page->fill($source, 'Papierfink KG')->keys($source, 'Tab');
    $page->wait(0.2);
    watchField($page, $field);
    $page->keys($field, 'ArrowRight');

    // The key is taken, the outdated value is not.
    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 0, 'value' => '']);

    waitUntil($page, "document.querySelector('{$field}').placeholder === 'Papierfink KG'");

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => 'Papierfink KG'])
        ->and(livewireStateOf($page, $source, $state))->toBe('Papierfink KG');

    $page->assertNoJavaScriptErrors();
})->with([
    'in a panel' => ['/demo', '[id="form.company"]', '[id="form.invoice_recipient"]', 'data.invoice_recipient'],
    'with a script that loaded after Livewire had started' => ['/late', '#first-company', '#first-invoice-recipient', 'invoiceRecipient'],
    // Its component is the one of the template it was moved out of.
    'in a field that is teleported to the end of the page' => ['/late', '#first-company', '#first-teleported', 'invoiceRecipient'],
]);

it('waits for a change that Livewire has not sent yet', function (): void {
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    slowDownAnswers($page);
    watchField($page, '#first-invoice-recipient');

    // Livewire collects changes for five milliseconds before it sends them: the key comes within those.
    $page->script(wireOf('#first-company').".\$set('company', 'Papierfink KG'); ".pressRightArrow().'; undefined');

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 0, 'value' => '']);

    waitUntil($page, "window.watched.placeholder === 'Papierfink KG'");

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => 'Papierfink KG']);

    $page->assertNoJavaScriptErrors();
});

it('waits for a change that Livewire holds back behind another request', function (): void {
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    slowDownAnswers($page);

    // A request of the component is on its way: Livewire sends the company only after its answer.
    $page->script(wireOf('#first-company').'.$refresh() && undefined');
    $page->wait(0.2);
    $page->fill('#first-company', 'Papierfink KG')->keys('#first-company', 'Tab');
    $page->wait(0.2);
    watchField($page, '#first-invoice-recipient');
    $page->keys('#first-invoice-recipient', 'ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 0, 'value' => '']);

    waitUntil($page, "window.watched.placeholder === 'Papierfink KG'");

    // The first answer did not know the company yet.
    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => 'Papierfink KG'])
        ->and(livewireStateOf($page, '#first-company', 'invoiceRecipient'))->toBe('Papierfink KG');

    $page->assertNoJavaScriptErrors();
});

it('forgets the key when the request is cancelled before it is sent', function (): void {
    $wire = wireOf('#first-company');
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    watchField($page, '#first-invoice-recipient');

    // As Filament cancels what it loads later: within the interceptor, where Livewire tells nobody else of the end.
    $page->script("(() => { const wire = {$wire}; let isFirst = true; wire.\$interceptMessage(({ cancel }) => { isFirst && cancel(); isFirst = false }); window.Livewire.fireAction(wire, '\$refresh', [], { async: true }).catch(() => {}); ".pressRightArrow().' })()');
    $page->wait(0.3);

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 0, 'value' => '']);

    // The next answer about the component is not one the key waited for.
    $page->script($wire.'.$refresh().then(() => { window.isAnswered = true }); undefined');
    waitUntil($page, 'window.isAnswered === true');

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 0, 'value' => ''])
        ->and($page->script('document.activeElement === window.watched'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

it('keeps waiting for the answer when an action of the component is cancelled meanwhile', function (): void {
    $wire = wireOf('#first-company');
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    slowDownAnswers($page);

    $page->fill('#first-company', 'Papierfink KG')->keys('#first-company', 'Tab');
    $page->wait(0.2);
    watchField($page, '#first-invoice-recipient');
    $page->keys('#first-invoice-recipient', 'ArrowRight');
    // It ends without being sent, while the company is still on its way.
    $page->script("(() => { const stop = window.Livewire.interceptAction(({ action }) => action.cancel()); window.Livewire.fireAction({$wire}, '\$refresh', [], { async: true }).catch(() => {}); stop(); })()");

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 0, 'value' => '']);

    waitUntil($page, "window.watched.placeholder === 'Papierfink KG'");

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => 'Papierfink KG']);

    $page->assertNoJavaScriptErrors();
});

it('does not wait for a poll that Livewire cancelled, as a request was on its way', function (): void {
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    $page->script(<<<'JS'
        (() => {
            const send = window.fetch;

            window.requests = 0;
            window.answers = 0;
            window.cancelled = 0;
            window.fetch = async (...request) => {
                window.requests++;
                await new Promise((go) => setTimeout(go, 500));

                return send(...request).finally(() => window.answers++);
            };
            window.Livewire.interceptAction(({ action }) => { action.isCancelled() && window.cancelled++; });
            document.querySelector('#first-company').insertAdjacentHTML('afterend', '<div id="poll" wire:poll.100ms></div>');
        })()
        JS);

    // The first poll is on its way, and Livewire cancels those that follow.
    waitUntil($page, 'window.cancelled > 0');
    $page->script("document.querySelector('#poll')?.remove()");
    waitUntil($page, 'window.answers === window.requests');
    $page->wait(0.3);
    watchField($page, '#first-invoice-recipient');
    $page->keys('#first-invoice-recipient', 'ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => 'Blautal Bau GmbH'])
        ->and($page->script('[window.requests, window.answers]'))->toBe([1, 1]);

    $page->assertNoJavaScriptErrors();
});

it('leaves a field alone that was filled or left before the answer came', function (string $meanwhile, string $value): void {
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    slowDownAnswers($page);

    $page->fill('#first-company', 'Papierfink KG')->keys('#first-company', 'Tab');
    $page->wait(0.2);
    watchField($page, '#first-invoice-recipient');
    $page->keys('#first-invoice-recipient', ['ArrowRight', $meanwhile]);

    waitUntil($page, "document.querySelector('#first-invoice-recipient').placeholder === 'Papierfink KG'");

    expect($page->value('#first-invoice-recipient'))->toBe($value);

    $page->assertNoJavaScriptErrors();
})->with([
    'filled' => ['7', '7'],
    'left' => ['Tab', ''],
]);

it('does not wait for the answer of another component', function (string $other, string $field): void {
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    slowDownAnswers($page);

    $page->script(wireOf($other).'.$refresh() && undefined');
    $page->wait(0.2);
    watchField($page, $field);
    $page->keys($field, 'ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => 'Blautal Bau GmbH']);

    $page->assertNoJavaScriptErrors();
})->with([
    'one beside the form' => ['#second-company', '#first-invoice-recipient'],
    'one around the form' => ['#around', '#inner-invoice-recipient'],
]);

it('takes nothing over when one of two requests brings no answer', function (): void {
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    // The first request is answered late, the second one fails before that.
    $page->script("(() => { const send = window.fetch; let requests = 0; window.fetch = async (...request) => { const isFirst = ++requests === 1; await new Promise((go) => setTimeout(go, isFirst ? 1500 : 500)); if (! isFirst) { throw new TypeError('Failed to fetch'); } return send(...request); }; })()");

    $page->fill('#first-company', 'Papierfink KG')->keys('#first-company', 'Tab');
    $page->wait(0.2);
    $page->fill('#first-note', 'Urgent')->keys('#first-note', 'Tab');
    $page->wait(0.2);
    watchField($page, '#first-invoice-recipient');
    $page->keys('#first-invoice-recipient', 'ArrowRight');

    waitUntil($page, "window.watched.placeholder === 'Papierfink KG'");

    // The note did not arrive: what the page shows is not all that was entered.
    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 0, 'value' => '']);
});

it('keeps waiting for its own answer when the request of another component fails', function (): void {
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    // The first request is answered late, the second one fails before that.
    $page->script("(() => { const send = window.fetch; let requests = 0; window.fetch = async (...request) => { const isFirst = ++requests === 1; await new Promise((go) => setTimeout(go, isFirst ? 1500 : 500)); if (! isFirst) { throw new TypeError('Failed to fetch'); } return send(...request); }; })()");

    $page->fill('#first-company', 'Papierfink KG')->keys('#first-company', 'Tab');
    $page->wait(0.2);
    $page->script(wireOf('#second-company').'.$refresh() && undefined');
    $page->wait(0.2);
    watchField($page, '#first-invoice-recipient');
    $page->keys('#first-invoice-recipient', 'ArrowRight');

    waitUntil($page, "window.watched.placeholder === 'Papierfink KG'");

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => 'Papierfink KG']);
});

it('takes over at once when the request was cancelled before it was sent', function (): void {
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    $page->script('window.Livewire.interceptMessage(({ cancel }) => cancel()) && undefined');

    $page->fill('#first-company', 'Papierfink KG')->keys('#first-company', 'Tab');
    $page->wait(0.2);
    watchField($page, '#first-invoice-recipient');
    $page->keys('#first-invoice-recipient', 'ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => 'Blautal Bau GmbH']);
});

it('takes nothing over when the request brings no answer, and forgets the key', function (string $ending): void {
    $page = visit('/late')->assertPathIs('/late');
    waitUntil($page, 'window.isScriptLoaded === true');
    $page->script($ending);

    $page->fill('#first-company', 'Papierfink KG')->keys('#first-company', 'Tab');
    $page->wait(0.2);
    watchField($page, '#first-invoice-recipient');
    $page->keys('#first-invoice-recipient', 'ArrowRight');

    waitUntil($page, 'window.hasEnded === true');
    $page->wait(0.3);

    // The field still shows the company from before: taking it over now would store what is outdated.
    expect($page->script('window.watched.placeholder'))->toBe('Blautal Bau GmbH')
        ->and(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 0, 'value' => '']);

    // No request is on its way anymore: the key works again, for what the field shows.
    $page->keys('#first-invoice-recipient', 'ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => 'Blautal Bau GmbH']);
})->with([
    'a connection that fails' => "(() => { window.fetch = async () => { await new Promise((go) => setTimeout(go, 500)); window.hasEnded = true; throw new TypeError('Failed to fetch'); }; })()",
    'an error of the server' => "(() => { window.Livewire.interceptMessage(({ onError }) => onError(({ preventDefault }) => preventDefault())); window.fetch = async () => { await new Promise((go) => setTimeout(go, 500)); window.hasEnded = true; return new Response('Server Error', { status: 500 }); }; })()",
    'a request that is cancelled' => '(() => { window.Livewire.interceptMessage(({ cancel }) => { setTimeout(() => { cancel(); window.hasEnded = true; }, 500); }); const send = window.fetch; window.fetch = async (...request) => { await new Promise((go) => setTimeout(go, 2000)); return send(...request); }; })()',
]);

it('takes over the day of a date picker, a field with a placeholder of its own kind', function (): void {
    $field = '[id="form.delivered_on"]';
    $wire = wireOf($field);
    $page = visit('/demo')->assertSee('Fallback placeholders');
    // The picker loads after the page.
    waitUntil($page, "document.querySelector('{$field}')?._x_model !== undefined && window.fallbackPlaceholderKey === true");

    expect($page->script("(() => { const field = document.querySelector('{$field}'); window.sameField = field; return [field.placeholder, field.hasAttribute('data-fallback-placeholder')] })()"))
        ->toBe(['15.01.2027', true]);

    slowDownAnswers($page);
    $page->script("{$wire}.\$set('data.invoiced_on', '2027-02-02'); undefined");
    $page->wait(0.2);
    watchField($page, $field);
    $page->keys($field, 'ArrowRight');

    // The key waits for the answer about the invoice date.
    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 0, 'value' => '']);

    waitUntil($page, "document.querySelector('{$field}').placeholder === '02.02.2027'");

    // Livewire leaves the picker alone: the day went to the input that was there before, which kept the focus.
    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => '02.02.2027'])
        ->and($page->script("[document.querySelector('{$field}') === window.sameField, document.activeElement === window.sameField]"))->toBe([true, true]);

    // Leaving the input reads the day that stands in it.
    $page->keys($field, 'Tab');
    waitUntil($page, "{$wire}.data.delivered_on === '2027-02-02'");

    // No invoice date, no day that applies: the placeholder goes, and the mark with it.
    $page->script("{$wire}.\$set('data.delivered_on', null); {$wire}.\$set('data.invoiced_on', null); undefined");
    waitUntil($page, "window.sameField.placeholder === '' && window.sameField.value === ''");
    watchField($page, $field);
    $page->keys($field, 'ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => false, 'inputs' => 0, 'value' => ''])
        ->and($page->script("[document.querySelector('{$field}') === window.sameField, window.sameField.hasAttribute('data-fallback-placeholder')]"))->toBe([true, false]);

    $page->assertNoJavaScriptErrors();
});

it('takes over the placeholder on a page without Livewire, imported as a bundle imports it', function (): void {
    $page = visit('/plain')->assertPathIs('/plain');
    waitUntil($page, 'window.fallbackPlaceholderKey === true');
    watchField($page, '#field');

    $page->keys('#field', 'ArrowRight');

    expect(outcomeOfKey($page))->toBe(['taken' => true, 'inputs' => 1, 'value' => 'Inherited'])
        ->and($page->script('window.Livewire === undefined'))->toBeTrue();

    $page->assertNoJavaScriptErrors();
});
