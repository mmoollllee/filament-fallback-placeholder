<?php

namespace Workbench\App\Livewire;

use Livewire\Component;

/** A field whose placeholder follows the field before, without Filament around it. */
class FollowingField extends Component
{
    /** Tells the fields of one form on the page from those of another. */
    public string $form;

    public string $company = 'Blautal Bau GmbH';

    public string $note = '';

    public string $invoiceRecipient = '';

    public function render(): string
    {
        return <<<'BLADE'
            <form>
                <input id="{{ $form }}-company" wire:model.live.blur="company">
                <input id="{{ $form }}-invoice-recipient" wire:model="invoiceRecipient" data-fallback-placeholder placeholder="{{ $company }}">
                <input id="{{ $form }}-note" wire:model.live.blur="note">

                <template x-teleport="body">
                    <input id="{{ $form }}-teleported" wire:model="invoiceRecipient" data-fallback-placeholder placeholder="{{ $company }}">
                </template>
            </form>
            BLADE;
    }
}
