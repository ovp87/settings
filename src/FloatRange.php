<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use InvalidArgumentException;
use Oulaa\Settings\Repositories\SettingRepository;

/** @extends Setting<?float> */
class FloatRange extends Setting
{
    public ?float $value;

    public function __construct(
        /** the key you'd use to look up this specific setting */
        public readonly string $key,
        /** a human-readable title describing this setting */
        public string $title,
        /** An optional human-readable description of what this setting governs */
        public ?string $description,
        public float $min,
        public float $max,
        /** The default value of this setting, if nothing else is defined */
        public float $defaultValue,
        /** Governs if this setting should be editable in a backend setting */
        public readonly bool $editable,
        /**
         * Determines if this setting should be included when returning the setting to the frontend,
         * examples of this that should be considered sensitive might be third party api credentials etc.
         */
        public readonly bool $isSensitive,
        public float $step = 0.01,
        public ?string $minLabel = null,
        public ?string $maxLabel = null,
        /**
         * An array of laravel validation rules,
         * that are run whenever you attempt to save a new value to this setting in the backend.
         */
        public array $rules = [],
    ){
        $this->type = 'float_range';

        if ($min > $max) {
            throw new InvalidArgumentException("min can not be larger than max for setting $this->key");
        }

        if ($defaultValue < $min || $defaultValue > $max) {
            throw new InvalidArgumentException("defaultValue must be between min and max for setting $this->key");
        }

        $this->loadValue();

        $this->rules = array_filter($rules, function($rule) {
            return !in_array($rule, ['numeric', 'integer']) &&
                !str_starts_with($rule, 'min:') &&
                !str_starts_with($rule, 'max:') &&
                !str_starts_with($rule, 'between:') &&
                !str_starts_with($rule, 'step:');
        });

        $this->rules = array_merge($this->rules, [
            "numeric",
            "min:$min",
            "max:$max",
            function ($attribute, $value, $fail) {
                if (!is_numeric($value)) {
                    return;
                }

                $adjustedValue = (float)$value - $this->min;
                $remainder = fmod($adjustedValue, $this->step);

                $epsilon = $this->step * 1e-6;
                if (abs($remainder) > $epsilon && abs($remainder - $this->step) > $epsilon) {
                    $fail("The $attribute must be in increments of {$this->step} from the minimum value {$this->min}.");
                }
            }
        ]);

        parent::__construct();
    }

    protected function loadValue(): void
    {
        $rawValue = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;
        $this->value = (is_float($rawValue) || is_int($rawValue)) ? (float) $rawValue : $this->defaultValue;
    }

    protected function castInputValue(mixed $value): mixed
    {
        if (is_string($value) && is_numeric($value)) {
            return (float) $value;
        }
        return $value;
    }


    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'min'       => $this->min,
            'max'       => $this->max,
            'step'      => $this->step,
            'min_label' => $this->minLabel,
            'max_label' => $this->maxLabel,
        ]);
    }
}
