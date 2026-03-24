<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Oulaa\Settings\Repositories\SettingRepository;

/** @extends Setting<bool> */
class Boolean extends Setting
{
    public bool $value;

    public function __construct(
        /** the key you'd use to look up this specific setting */
        public readonly string $key,
        /** a human-readable title describing this setting */
        public string $title,
        /** An optional human-readable description of what this setting governs */
        public ?string $description,
        /** The default value of this setting, if nothing else is defined */
        public bool $defaultValue,
        /** Governs if this setting should be editable in a backend setting */
        public readonly bool $editable,
        /**
         * Determines if this setting should be included when returning the setting to the frontend,
         * examples of this that should be considered sensitive might be third party api credentials etc.
         */
        public readonly bool $isSensitive,
        /**
         * An array of laravel validation rules,
         * that are run whenever you attempt to save a new value to this setting in the backend.
         */
        public array $rules = [],
    ){
        $this->type = 'boolean';
        $this->loadValue();
        parent::__construct();
    }

    protected function loadValue(): void
    {
        // Cannot call parent::loadValue() here: the parent assigns directly to
        // $this->value which is typed `bool`. Assigning a non-bool (e.g. the string
        // "1" from a corrupted row) would throw TypeError *before* we can guard.
        // Instead we fetch the raw value ourselves and guard before assignment.
        $rawValue = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;

        $this->value = is_bool($rawValue) ? $rawValue : $this->defaultValue;
    }

    protected function castInputValue(mixed $value): mixed
    {
        if (is_bool($value)) {
            return $value;
        }

        // Cast common string/int representations from HTML forms and JSON.
        $cast = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $cast ?? $value;
    }

    /**
     * HTML checkboxes are not submitted when unchecked, so an absent
     * boolean in a form POST means "false". Override to handle this.
     */
    public function onAbsentFromRequest(): void
    {
        $this->setValue(false);
    }

    public function toUnsafeArray(): array
    {
        return $this->baseArray();
    }
}
