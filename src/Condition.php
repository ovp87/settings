<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Illuminate\Contracts\Support\Arrayable;

class Condition implements Arrayable
{
    private function __construct(
        public readonly string $key,
        public readonly string $operator,
        public readonly mixed $value,
    ) {}

    public static function equals(string $key, string|int|float|bool $value): self
    {
        return new self($key, 'equals', $value);
    }

    public static function in(string $key, array $values): self
    {
        return new self($key, 'in', array_values($values));
    }

    public static function truthy(string $key): self
    {
        return new self($key, 'truthy', true);
    }

    public static function falsy(string $key): self
    {
        return new self($key, 'falsy', false);
    }

    public static function notEquals(string $key, string|int|float|bool $value): self
    {
        return new self($key, 'not_equals', $value);
    }

    public static function notIn(string $key, array $values): self
    {
        return new self($key, 'not_in', array_values($values));
    }

    /**
     * Visible when an array-valued setting (MultiSelect, Tags) contains a specific item.
     */
    public static function contains(string $key, string $item): self
    {
        return new self($key, 'contains', $item);
    }

    /**
     * Visible when an array-valued setting does NOT contain a specific item.
     */
    public static function notContains(string $key, string $item): self
    {
        return new self($key, 'not_contains', $item);
    }

    /**
     * Evaluate this condition against a given setting value.
     */
    public function evaluate(mixed $settingValue): bool
    {
        return match ($this->operator) {
            'equals'       => $settingValue == $this->value,
            'not_equals'   => $settingValue != $this->value,
            'in'           => in_array($settingValue, $this->value, false),
            'not_in'       => ! in_array($settingValue, $this->value, false),
            'truthy'       => is_array($settingValue) ? ! empty($settingValue) : (bool) $settingValue,
            'falsy'        => is_array($settingValue) ? empty($settingValue) : ! (bool) $settingValue,
            'contains'     => is_array($settingValue) && in_array($this->value, $settingValue, false),
            'not_contains' => ! is_array($settingValue) || ! in_array($this->value, $settingValue, false),
            default        => true,
        };
    }

    public function toArray(): array
    {
        return [
            'key'      => $this->key,
            'operator' => $this->operator,
            'value'    => $this->value,
        ];
    }
}
