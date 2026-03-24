<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use InvalidArgumentException;
use Oulaa\Settings\Repositories\SettingRepository;

/** @extends Setting<?int> */
class IntRange extends Setting
{
    public ?int $value;

    public function __construct(
        /** the key you'd use to look up this specific setting */
        public readonly string $key,
        /** a human-readable title describing this setting */
        public string $title,
        /** An optional human-readable description of what this setting governs */
        public ?string $description,
        public int $min,
        public int $max,
        /** The default value of this setting, if nothing else is defined */
        public int $defaultValue,
        /** Governs if this setting should be editable in a backend setting */
        public readonly bool $editable,
        /**
         * Determines if this setting should be included when returning the setting to the frontend,
         * examples of this that should be considered sensitive might be third party api credentials etc.
         */
        public readonly bool $isSensitive,
        public ?string $minLabel = null,
        public ?string $maxLabel = null,
        /**
         * An array of laravel validation rules,
         * that are run whenever you attempt to save a new value to this setting in the backend.
         */
        public array $rules = [],
    ){
        $this->type = 'int_range';

        if ($min > $max) {
            throw new InvalidArgumentException("min can not be larger than max for setting $this->key");
        }

        if ($defaultValue < $min || $defaultValue > $max) {
            throw new InvalidArgumentException("defaultValue must be between min and max for setting $this->key");
        }

        $this->loadValue();

        /**
         * This setting has some implicit rules.
         */
        $this->rules = array_filter($rules, function($rule) {
            return !in_array($rule, ['integer', 'numeric', 'between']) &&
                !str_starts_with($rule, 'min:') &&
                !str_starts_with($rule, 'max:') &&
                !str_starts_with($rule, 'between:');
        });

        $this->rules = array_merge($this->rules, [
            "integer",
            "min:$min",
            "max:$max"
        ]);

        parent::__construct();
    }

    protected function loadValue(): void
    {
        $rawValue = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;
        if (is_int($rawValue)) {
            $this->value = $rawValue;
        } elseif (is_float($rawValue) && floor($rawValue) === $rawValue) {
            $this->value = (int) $rawValue;
        } else {
            $this->value = $this->defaultValue;
        }
    }

    protected function castInputValue(mixed $value): mixed
    {
        // Reject decimal strings so "3.7" fails validation rather than silently
        // being truncated to 3 by an (int) cast.
        if (is_string($value) && is_numeric($value) && !str_contains($value, '.')) {
            return (int) $value;
        }
        return $value;
    }


    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'min'       => $this->min,
            'max'       => $this->max,
            'min_label' => $this->minLabel,
            'max_label' => $this->maxLabel,
        ]);
    }
}
