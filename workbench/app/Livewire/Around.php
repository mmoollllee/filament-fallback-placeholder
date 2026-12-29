<?php

namespace Workbench\App\Livewire;

use Livewire\Component;

/** A component around a form: its requests are not those of the form inside. */
class Around extends Component
{
    public function render(): string
    {
        return <<<'BLADE'
            <div id="around">
                @livewire(\Workbench\App\Livewire\FollowingField::class, ['form' => 'inner'])
            </div>
            BLADE;
    }
}
