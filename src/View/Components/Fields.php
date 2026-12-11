<?php

namespace RSE\DynaFields\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\Component;
use RSE\DynaFields\Support\FieldSet;

/**
 * <x-dynafields::fields :subject="$record" action="create" :owner="$type" />
 *
 * Renders the subject's custom field inputs as plain `fields[{id}]` controls that post with the
 * host form; save them with HasCustomFields::syncCustomFields(). No Livewire needed. To switch
 * the owner on a create form, reload this markup from an app route that resolves the owner
 * itself (route binding, company scope); never take an owner class name from the request.
 */
class Fields extends Component
{
    public function __construct(
        public Model $subject,
        public string $action = 'edit',
        public ?Model $owner = null,
    ) {}

    public function render(): View
    {
        return view('dynafields::components.fields', FieldSet::for($this->subject, $this->action, $this->owner)->viewData());
    }
}
