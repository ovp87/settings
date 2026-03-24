<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\Validator;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Repositories\SettingRepository;

/**
 * @template TValue The type of the setting's value (e.g. bool, ?string, ?int).
 *
 * @property TValue $value
 * @property TValue $defaultValue
 */
abstract class Setting implements Arrayable
{
    abstract public string $key { get; }
    abstract public string $title { get; }
    abstract public ?string $description { get; }
    abstract public bool $editable { get; }
    abstract public bool $isSensitive { get; }
    abstract public array $rules { get; }

    public protected(set) string $type = 'setting';
    public bool $validState;
    public array $errors;

    public function __construct()
    {
        $this->validate();
    }

    protected function validate(): void
    {
        $validator = Validator::make(
            data: [$this->key => $this->value],
            rules: [$this->key => $this->rules]
        );

        $this->validState = $validator->passes();
        $this->errors = $validator->errors()->all();
    }

    /**
     * Hook for subclasses to coerce input before setValue() runs its comparison and assignment.
     * Override this instead of duplicating setValue() just to prepend a cast.
     */
    protected function castInputValue(mixed $value): mixed
    {
        return $value;
    }

    public function setValue($value): static
    {
        $value = $this->castInputValue($value);

        // Allow setting to the same value (e.g., from form resubmission)
        if ($this->value === $value) {
            return $this;
        }

        // Only enforce editable check if value is actually changing
        if (!$this->editable) {
            throw new InvalidSettingState("Cannot modify non-editable setting: {$this->key}");
        }

        $this->value = $value;
        $this->validate();

        return $this;
    }

    /**
     * @throws InvalidSettingState
     */
    public function save(): static
    {
        if (! $this->editable) {
            throw new InvalidSettingState("Setting $this->key is not editable");
        }

        if (! $this->validState) {

            $errorsAsString = implode(', ', $this->errors);

            if ($errorsAsString) {
                throw new InvalidSettingState('Invalid setting state: ' . $errorsAsString);
            }

            throw new InvalidSettingState('Invalid setting state ' . $this->key);
        }

        $this->persist();
        return $this;
    }

    public function toArray(): array
    {
        if ($this->isSensitive) {
            return array_merge($this->baseArray(), [
                'value'         => null,
                'default_value' => null,
            ]);
        }

        return $this->toUnsafeArray();
    }

    /**
     * Called when this setting's key is absent from an incoming request.
     * Override to change the "missing = ?" semantics for a setting type.
     */
    public function onAbsentFromRequest(): void
    {
        // Default: missing key means "no change", keep the existing value.
    }

    protected function persist(): void
    {
        app(SettingRepository::class)->updateOrCreate($this->key, $this->value, $this->type);
    }

    /**
     * Serialise $value for JSON output. Override when the stored type (e.g. an
     * object) must be converted to a plain scalar/array. Called by baseArray().
     */
    protected function serializeValue(): mixed
    {
        return $this->value;
    }

    /**
     * Serialise $defaultValue for JSON output. Override alongside serializeValue().
     */
    protected function serializeDefaultValue(): mixed
    {
        return $this->defaultValue;
    }

    /**
     * The common fields shared by every setting type.
     * Subclasses call array_merge($this->baseArray(), [...]) in toUnsafeArray()
     * to add their type-specific keys without repeating the base set.
     */
    protected function baseArray(): array
    {
        return [
            'key'           => $this->key,
            'title'         => $this->title,
            'description'   => $this->description,
            'value'         => $this->serializeValue(),
            'default_value' => $this->serializeDefaultValue(),
            'is_editable'   => $this->editable,
            'errors'        => $this->errors,
            'is_valid'      => $this->validState,
            'is_sensitive'  => $this->isSensitive,
            'type'          => $this->type,
        ];
    }

    abstract public function toUnsafeArray(): array;

    protected function loadValue(): void
    {
        $settingsRepository = app(SettingRepository::class);
        $this->value = $settingsRepository->getValueByKey($this->key) ?? $this->defaultValue;
    }
}
