<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Repositories\SettingRepository;

/** @extends Setting<?EnumOption> */
class Enum extends Setting
{
    public ?EnumOption $value;

    public function __construct(
        /** The key you'd use to look up this specific setting */
        public readonly string $key,
        /** A human-readable title describing this setting */
        public string $title,
        /** An optional human-readable description of what this setting governs */
        public ?string $description,
        /** The default value of this setting, if nothing else is defined */
        public ?EnumOption $defaultValue,
        /** Governs if this setting should be editable in a backend setting */
        public readonly bool $editable,
        /**
         * Determines if this setting should be included when returning the setting to the frontend,
         * examples of this that should be considered sensitive might be third party api credentials etc.
         */
        public readonly bool $isSensitive,
        /** @var array<EnumOption> The available options for this enum */
        public array $options,
        /**
         * An array of laravel validation rules,
         * that are run whenever you attempt to save a new value to this setting in the backend.
         */
        public array $rules = [],
    ) {
        $this->type = 'enum';

        // Validate that no two options share the same value string.
        $seen = [];
        foreach ($this->options as $option) {
            if (isset($seen[$option->value])) {
                throw new InvalidArgumentException("Duplicate option value '{$option->value}' in Enum setting '{$this->key}'.");
            }
            $seen[$option->value] = true;
        }

        $this->loadValue();
        parent::__construct();
    }

    /**
     * Validate the string value inside the EnumOption, not the object itself.
     * Rules like `string` or `in:a,b,c` must operate on the scalar value.
     */
    protected function validate(): void
    {
        $validator = Validator::make(
            data: [$this->key => $this->value?->value],
            rules: [$this->key => $this->rules]
        );

        $this->validState = $validator->passes();
        $this->errors = $validator->errors()->all();
    }

    /**
     * Override loadValue to convert database arrays to EnumOption objects.
     * We skip parent::loadValue() because the base class assigns the raw mixed value
     * directly to $this->value, which would violate the ?EnumOption type declaration.
     */
    protected function loadValue(): void
    {
        $settingsRepository = app(SettingRepository::class);
        $rawValue = $settingsRepository->getValueByKey($this->key) ?? $this->defaultValue;

        if (is_array($rawValue) && array_key_exists('value', $rawValue) && array_key_exists('title', $rawValue)) {
            // Resolve against the live $options array so that stale title/description
            // data stored in the DB does not shadow the current PHP option definitions.
            try {
                $this->value = $this->resolveOption($rawValue['value']);
            } catch (InvalidSettingState) {
                Log::warning("Enum setting '{$this->key}': stored value '{$rawValue['value']}' could not be resolved to a valid option; falling back to default.", [
                    'key' => $this->key,
                ]);
                $this->value = $this->defaultValue;
            }
        } elseif ($rawValue instanceof EnumOption) {
            $this->value = $rawValue;
        } elseif (is_string($rawValue)) {
            // Bare string — stored by an older version or a direct DB write.
            // Try to resolve against the registered options before falling back.
            try {
                $this->value = $this->resolveOption($rawValue);
            } catch (InvalidSettingState) {
                Log::warning("Enum setting '{$this->key}': stored value could not be resolved to a valid option; falling back to default.", [
                    'key' => $this->key,
                ]);
                $this->value = $this->defaultValue;
            }
        } else {
            $this->value = null;
        }
    }

    /**
     * @param string|EnumOption|null $value
     * @throws InvalidSettingState
     */
    public function setValue(mixed $value): static
    {
        $value = $this->castInputValue($value);

        $normalized = match (true) {
            is_null($value) => null,
            is_string($value) => $this->resolveOption($value),
            $value instanceof EnumOption => $this->resolveOption($value->value),
            default => throw new InvalidSettingState(
                "Setting '{$this->key}' expects a string, EnumOption, or null"
            ),
        };

        if ($normalized?->value === $this->value?->value) {
            return $this;
        }

        if (!$this->editable) {
            throw new InvalidSettingState("Cannot modify non-editable setting: {$this->key}");
        }

        $this->value = $normalized;
        $this->validate();
        return $this;
    }

    private function resolveOption(string $value): EnumOption
    {
        foreach ($this->options as $option) {
            if ($option->value === $value) {
                return $option;
            }
        }

        throw new InvalidSettingState("'{$value}' is not a valid option for setting '{$this->key}'");
    }

    protected function persist(): void
    {
        // Store only the scalar value string, not the full EnumOption object.
        // This avoids stale title/description metadata lingering in the DB
        // and keeps the stored format consistent with loadValue()'s string path.
        app(SettingRepository::class)->updateOrCreate(
            $this->key,
            $this->value?->value,
            $this->type,
        );
    }

    protected function serializeValue(): mixed
    {
        return $this->value?->toArray();
    }

    protected function serializeDefaultValue(): mixed
    {
        return $this->defaultValue?->toArray();
    }

    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'options' => array_map(fn(EnumOption $o) => $o->toArray(), $this->options),
        ]);
    }
}
