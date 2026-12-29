<?php

namespace Mmoollllee\FilamentFallbackPlaceholder;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;

/**
 * `->fallbackPlaceholder($value)` on every form field that has a placeholder: the value that
 * applies while the field is empty, a default or an inherited one. The field is saved empty
 * and the value resolved where it is used, so a later change of its source still gets there.
 *
 * The mark on the input tells such a placeholder from an example or a hint, which stays a
 * plain `placeholder()`: only what is marked is taken over with the right arrow key
 * (resources/js/fallback-placeholder.js). `->fallbackPlaceholder($value, example: 'e.g. …')`
 * shows an example without a mark while no value applies. Without one the field keeps the
 * hint it had before.
 */
final class FallbackPlaceholder
{
    /** Marks the input whose placeholder the right arrow key takes over. */
    public const ATTRIBUTE = 'data-fallback-placeholder';

    public static function register(): void
    {
        Field::macro('fallbackPlaceholder', function (string|Closure|null $value, string|Closure|null $example = null): Field {
            // Stands for every field with a placeholder: one with an input, one whose input
            // holds something else than the field's value, and one without an input.
            /** @var TextInput|TagsInput|MarkdownEditor $this */
            $shown = 0;

            // What the field showed so far: a placeholder() set before, or its own hint,
            // such as "Select an option". It stays while neither a value nor an example is there.
            // A field without a placeholder has none, and fails below as placeholder() itself does.
            $hint = $this->placeholder ?? null;

            // Counts how often the field shows the value. While none applies it shows the
            // example or its hint, and a placeholder() set later is one as well: none of them counts.
            $this->placeholder(function (Field $component) use ($value, $example, $hint, &$shown): mixed {
                $applies = $component->evaluate($value);

                if (blank($applies)) {
                    return $component->evaluate($example) ?? $component->evaluate($hint);
                }

                $shown++;

                return $applies;
            });

            // The input of a tags input is empty although tags are set: it holds the next one.
            if (method_exists($this, 'extraInputAttributes') && (! $this instanceof TagsInput)) {
                $this->extraInputAttributes(function (Field $component) use (&$shown): array {
                    /** @var TextInput $component */
                    $before = $shown;
                    $component->getPlaceholder();

                    return $shown > $before ? [FallbackPlaceholder::ATTRIBUTE => true] : [];
                }, merge: true);
            }

            return $this;
        });
    }

    /**
     * The mark for the input of a field, as long as there is a value to take over. For a
     * field that shows the value in another way than `placeholder()`:
     * `->extraInputAttributes(FallbackPlaceholder::mark($value), merge: true)`.
     *
     * `$shown` tells what the field shows in that place and returns it as text (`?string`).
     * The mark then holds only while that is the value, so a hint set later is an example
     * again. The two are compared as text: a hint that reads like the value cannot be told
     * from it.
     *
     * Evaluated by the component that renders: a row of a repeater is a copy of the field
     * the macro was called on, and that one would answer for itself.
     */
    public static function mark(string|Closure|null $value, ?Closure $shown = null): Closure
    {
        return function (Field $component) use ($value, $shown): array {
            $applies = $component->evaluate($value);

            return filled($applies) && (($shown === null) || ($component->evaluate($shown) === (string) $applies))
                ? [self::ATTRIBUTE => true]
                : [];
        };
    }
}
