<?php

namespace RSE\DynaFields\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use RSE\DynaFields\Models\CustomField;

/**
 * The fields a subject shows for an owner, with their current values. Shared by the Blade
 * component (no Livewire needed) and the Livewire form, so both render the same inputs.
 * The owner is always a model the app resolved; a class name from the request never gets here.
 */
class FieldSet
{
    /**
     * @param  Collection<int, Model>  $values  the subject's CustomFieldValue rows
     */
    public function __construct(
        public string $subjectType,
        public ?Model $subject,
        public Collection $values,
        public ?Model $owner = null,
        public string $action = 'edit',
    ) {}

    public static function for(Model $subject, string $action = 'edit', ?Model $owner = null): static
    {
        return new static(
            subjectType: $subject::class,
            subject: $subject->exists ? $subject : null,
            values: $subject->exists ? $subject->customFieldValues : collect(),
            owner: $owner ?? $subject->customFieldOwner(),
            action: $action,
        );
    }

    /**
     * @return array{fields: Collection, valueArray: Collection, fileValues: array, action: string}
     */
    public function viewData(): array
    {
        $fields = $this->fields();

        return [
            'fields'     => $fields,
            'valueArray' => $this->values->pluck('value', 'custom_field_id'),
            'fileValues' => $this->fileValues($fields),
            'action'     => $this->action,
        ];
    }

    public function fields(): Collection
    {
        $fieldModel = config('dynafields.models.custom_field', CustomField::class);

        return $this->annotate($fieldModel::forSubject($this->subjectType, $this->owner)->orderBy('order')->get());
    }

    public function fileValues(Collection $fields): array
    {
        $fileFieldIds = $fields->where('type', 'file')->pluck('id')->all();

        if (empty($fileFieldIds) || $this->action === 'create') {
            return [];
        }

        $relevant = $this->values->whereIn('custom_field_id', $fileFieldIds);

        if ($relevant->isEmpty()) {
            return [];
        }

        $relevant->loadMissing('field');

        return $relevant
            ->mapWithKeys(fn ($value) => [$value->custom_field_id => $value->retrieveFileValue($this->subject)])
            ->all();
    }

    protected function annotate(Collection $fields): Collection
    {
        $seenNames = [];
        $ownerKey  = $this->owner?->getKey();

        return $fields->map(function ($field) use (&$seenNames, $ownerKey) {
            $nameArr   = is_array($field->name) ? $field->name : [];
            $fieldName = $nameArr[app()->getLocale()] ?? reset($nameArr) ?: $field->name;

            $field->is_readonly    = isset($seenNames[$fieldName]);
            $field->is_global      = $field->owner_type === null;
            $field->is_type_scoped = $field->owner_id === null && $field->owner_type !== null;
            $field->is_inherited   = $this->owner
                && in_array($field->owner_type, [$this->owner->getMorphClass(), $this->owner::class], true)
                && $field->owner_id !== $ownerKey;

            $seenNames[$fieldName] = true;

            return $field;
        });
    }
}
