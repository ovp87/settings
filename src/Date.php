<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Oulaa\Settings\Repositories\SettingRepository;

/**
 * Date or datetime setting backed by native HTML date / datetime-local inputs.
 *
 * Stores values as ISO strings: `Y-m-d` (date) or `Y-m-d\TH:i` (datetime).
 * Supports optional min/max bounds and a time toggle.
 *
 * @extends Setting<?string>
 */
class Date extends Setting
{
    public ?string $value;

    public function __construct(
        public readonly string $key,
        public string $title,
        public ?string $description,
        public ?string $defaultValue,
        public readonly bool $editable,
        public readonly bool $isSensitive,
        /** Whether to include time selection (datetime-local). */
        public bool $includeTime = false,
        /** Earliest allowed date/datetime (ISO format). */
        public ?string $min = null,
        /** Latest allowed date/datetime (ISO format). */
        public ?string $max = null,
        public ?string $placeholder = null,
        public array $rules = [],
    ) {
        $this->type = 'date';

        $this->rules = $this->buildRules();
        $this->loadValue();
        parent::__construct();
    }

    protected function loadValue(): void
    {
        $raw = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;
        $this->value = (is_string($raw) || is_null($raw)) ? $raw : $this->defaultValue;
    }

    protected function validate(): void
    {
        parent::validate();

        if (!$this->validState || $this->value === null) {
            return;
        }

        $format = $this->includeTime ? 'Y-m-d\TH:i' : 'Y-m-d';
        $parsed = \DateTimeImmutable::createFromFormat($format, $this->value);

        if (!$parsed || $parsed->format($format) !== $this->value) {
            $expected = $this->includeTime ? 'YYYY-MM-DDTHH:MM' : 'YYYY-MM-DD';
            $this->errors[] = "Date must be in {$expected} format.";
            $this->validState = false;
            return;
        }

        if ($this->min !== null) {
            $minParsed = \DateTimeImmutable::createFromFormat($format, $this->min);
            if ($minParsed && $parsed < $minParsed) {
                $this->errors[] = "Date must be on or after {$this->min}.";
                $this->validState = false;
            }
        }

        if ($this->max !== null) {
            $maxParsed = \DateTimeImmutable::createFromFormat($format, $this->max);
            if ($maxParsed && $parsed > $maxParsed) {
                $this->errors[] = "Date must be on or before {$this->max}.";
                $this->validState = false;
            }
        }
    }

    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'include_time' => $this->includeTime,
            'min'          => $this->min,
            'max'          => $this->max,
            'placeholder'  => $this->placeholder,
        ]);
    }

    private function buildRules(): array
    {
        $base = array_filter($this->rules, function ($rule) {
            return !in_array($rule, ['date', 'nullable']);
        });

        return array_merge(['nullable'], $base);
    }
}
