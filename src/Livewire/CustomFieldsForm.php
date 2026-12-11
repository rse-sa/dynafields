<?php

namespace RSE\DynaFields\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use RSE\DynaFields\Support\FieldSet;

/**
 * The Livewire mode of the fields form. Apps without Livewire use <x-dynafields::fields>,
 * which renders the same inputs through the same FieldSet.
 */
class CustomFieldsForm extends Component
{
    /** Existing field values for the subject (plucked collection, locked). */
    #[Locked]
    public Collection $values;

    /** Subject model class name (e.g. App\Models\Asset). */
    #[Locked]
    public string $subjectType;

    /** Subject model primary key (null for create action). */
    #[Locked]
    public ?string $subjectKey = null;

    /** Current owner model class name (can change on create). */
    #[Locked]
    public ?string $ownerType = null;

    /** Current owner model primary key (can change on create). */
    #[Locked]
    public ?string $ownerKey = null;

    /** 'create' or 'edit'. */
    #[Locked]
    public string $action = 'edit';

    public function mount(Model $subject, string $action, ?Model $owner = null): void
    {
        $this->subjectType = get_class($subject);
        $this->subjectKey  = $subject->exists ? $subject->getKey() : null;
        $this->action      = $action;
        $this->values      = $subject->exists ? $subject->customFieldValues : collect();

        $resolvedOwner   = $owner ?? $subject->customFieldOwner();
        $this->ownerType = $resolvedOwner ? get_class($resolvedOwner) : null;
        $this->ownerKey  = $resolvedOwner?->getKey();
    }

    /**
     * Listen for owner changes (e.g. user picks a different group).
     * Dispatch this event from your form: $dispatch('dynafields:owner-change', {ownerType, ownerKey})
     */
    #[On('dynafields:owner-change')]
    public function handleOwnerChange(string $ownerType, string $ownerKey): void
    {
        $this->ownerType = $ownerType;
        $this->ownerKey  = $ownerKey;
        $this->values    = collect(); // reset values when owner changes on create
    }

    public function render(): View
    {
        $fieldSet = new FieldSet(
            subjectType: $this->subjectType,
            subject: $this->subjectKey ? ($this->subjectType)::find($this->subjectKey) : null,
            values: $this->values,
            owner: $this->resolveOwner(),
            action: $this->action,
        );

        return view('dynafields::livewire.custom-fields-form', $fieldSet->viewData());
    }

    protected function resolveOwner(): ?Model
    {
        if (! $this->ownerType || ! $this->ownerKey) {
            return null;
        }

        return ($this->ownerType)::find($this->ownerKey);
    }
}
