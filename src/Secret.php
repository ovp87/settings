<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Oulaa\Settings\Repositories\SettingRepository;

/**
 * Masked text setting for sensitive values like API keys, tokens, and passwords.
 *
 * Behaves like Text but the frontend renders a password input with a reveal toggle.
 * The stored value is never masked — masking is purely a UI concern.
 *
 * @extends Setting<?string>
 */
class Secret extends Setting
{
    public ?string $value;

    public function __construct(
        public readonly string $key,
        public string $title,
        public ?string $description,
        public ?string $defaultValue,
        public readonly bool $editable,
        public readonly bool $isSensitive,
        public ?string $placeholder = null,
        public array $rules = [
            'nullable',
            'string',
            'max:255'
        ],
    ) {
        $this->type = 'secret';
        $this->loadValue();
        parent::__construct();
    }

    protected function loadValue(): void
    {
        $rawValue = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;
        $this->value = (is_string($rawValue) || is_null($rawValue)) ? $rawValue : $this->defaultValue;
    }

    public function setValue($value): static
    {
        // When sensitive, null from the frontend means "not touched" (the value
        // was redacted so the frontend never had it). Only update if a real
        // non-null string was submitted, or if there was no stored value.
        if ($this->isSensitive && $value === null && $this->value !== null) {
            return $this;
        }

        return parent::setValue($value);
    }

    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'placeholder' => $this->placeholder,
        ]);
    }
}
