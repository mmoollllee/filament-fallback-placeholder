# Changelog

All notable changes to `mmoollllee/filament-fallback-placeholder` will be documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.1] — 2026-12-31

### Fixed

- **The right arrow key no longer takes over an outdated placeholder while
  Livewire has not sent the change of the field before yet.** The script knew
  of a request only once it was sent. Livewire collects changes for five
  milliseconds first, and holds one back while another request of the same
  component is on its way: a key pressed in that time, or one that waited for
  the request before, took the placeholder as it was before the change. The
  script now counts a change from the moment Livewire is told of it. If the
  last thing the key waits for is cancelled before it is sent, no answer
  comes, and the key is forgotten.

Publish the script again after the update: `php artisan filament:assets`.

## [0.1.0] — 2026-12-29

### Added

- **`->fallbackPlaceholder($value)` on every Filament form field that has a
  placeholder.** It shows the value that applies while the field is empty, a
  default or an inherited one, and marks the input with
  `data-fallback-placeholder` as long as that value is not empty and the field
  still shows it: a `placeholder()` set later is an example again. A tags input
  and fields without `extraInputAttributes()` (Markdown editor, modal table
  select) show the placeholder without a mark. An `example` given as the second
  argument shows, without a mark, while no value applies; without one the field
  keeps the hint it had before, such as the "Select an option" of a select.
- **The right arrow key takes the placeholder of an empty, marked field over as
  its value.** Not with a modifier key, while an input method is composing, in
  a field that holds something or cannot be edited, at a plain `placeholder()`,
  or when a component around the field has taken the key already.
- **A placeholder that follows another field is taken over as it is after
  Livewire's answer.** While the component of the field still waits for one,
  the key is remembered, and the value is taken over once the answer is there,
  unless the field holds something or has lost the focus by then. A request
  that fails or is cancelled takes nothing over. Requests of a component
  around the one of the field do not count.
- **The script is a Filament asset on every panel page and a plain file for a
  bundle to import.** It has no imports and no build step, works without
  Livewire and with a Livewire that has started already, and registers itself
  once.
- **`FallbackPlaceholder::mark($value)`** for fields that show the value in
  another way than `placeholder()`, a date range picker for example. Told what
  the field shows, it marks the input only while that is the value.
- **A conflict with Livewire 4.0.0 and 4.0.1**, which report an answer before
  the page shows it.
- **A PHPStan stub** for the macro, loaded through `extra.phpstan.includes`.
