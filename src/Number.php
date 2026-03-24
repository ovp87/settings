<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Oulaa\Settings\Repositories\SettingRepository;

/**
 * Plain numeric input setting (as opposed to IntRange/FloatRange sliders).
 *
 * Supports optional min, max, step, prefix, and suffix.
 *
 * @extends Setting<int|float|null>
 */
class Number extends Setting
{
    public int|float|null $value;

    public function __construct(
        public readonly string $key,
        public string $title,
        public ?string $description,
        public int|float|null $defaultValue,
        public readonly bool $editable,
        public readonly bool $isSensitive,
        public ?float $min = null,
        public ?float $max = null,
        public ?float $step = null,
        public ?string $placeholder = null,
        /** Display prefix, e.g. "$" or "€" */
        public ?string $prefix = null,
        /** Display suffix, e.g. "%" or "kg" */
        public ?string $suffix = null,
        public array $rules = [
            'nullable',
            'numeric',
        ],
    ) {
        $this->type = 'number';

        if ($this->min !== null && $this->max !== null && $this->min > $this->max) {
            throw new \InvalidArgumentException("min cannot be larger than max for setting {$this->key}");
        }

        // Inject min/max rules when bounds are set
        if ($this->min !== null && !$this->hasRuleStartingWith('min:', $this->rules)) {
            $this->rules[] = "min:{$this->min}";
        }
        if ($this->max !== null && !$this->hasRuleStartingWith('max:', $this->rules)) {
            $this->rules[] = "max:{$this->max}";
        }

        $this->loadValue();
        parent::__construct();
    }

    protected function loadValue(): void
    {
        $raw = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;
        if (is_int($raw) || is_float($raw)) {
            $this->value = $raw;
        } elseif (is_string($raw) && is_numeric($raw)) {
            $this->value = str_contains($raw, '.') ? (float) $raw : (int) $raw;
        } elseif (is_null($raw)) {
            $this->value = null;
        } else {
            $this->value = $this->defaultValue;
        }
    }

    public function setValue($value): static
    {
        $cast = $this->castInputValue($value);

        // Non-numeric, non-null values can't be assigned to the typed property.
        // Store null and let validation surface the error.
        if ($cast !== null && !is_int($cast) && !is_float($cast)) {
            if ($value === $this->value) {
                return $this;
            }

            if (!$this->editable) {
                throw new \Oulaa\Settings\Exceptions\InvalidSettingState(
                    "Cannot modify non-editable setting: {$this->key}"
                );
            }

            $this->value = null;
            // Run validation with the original input so it produces the right error message
            $validator = \Illuminate\Support\Facades\Validator::make(
                [$this->key => $value],
                [$this->key => $this->rules],
            );
            $this->validState = $validator->passes();
            $this->errors = $validator->errors()->all();

            return $this;
        }

        return parent::setValue($cast);
    }

    protected function castInputValue(mixed $value): mixed
    {
        if (is_string($value) && is_numeric($value)) {
            return str_contains($value, '.') ? (float) $value : (int) $value;
        }

        return $value;
    }

    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'min'         => $this->min,
            'max'         => $this->max,
            'step'        => $this->step,
            'placeholder' => $this->placeholder,
            'prefix'      => $this->prefix,
            'suffix'      => $this->suffix,
        ]);
    }

    private function hasRuleStartingWith(string $prefix, array $rules): bool
    {
        foreach ($rules as $rule) {
            if (is_string($rule) && str_starts_with($rule, $prefix)) {
                return true;
            }
        }
        return false;
    }
}
