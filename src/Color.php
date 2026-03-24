<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Oulaa\Settings\Repositories\SettingRepository;

/**
 * Hex color setting with optional allowed-palette constraint.
 *
 * Stores and validates colors as 7-character hex strings (#rrggbb).
 * Supports an optional `palette` to restrict choices to a predefined set,
 * and `allowAlpha` to accept 9-character hex (#rrggbbaa).
 *
 * @extends Setting<?string>
 */
class Color extends Setting
{
    public ?string $value;

    private const HEX_PATTERN = '/^#[0-9a-fA-F]{6}$/';
    private const HEX_ALPHA_PATTERN = '/^#[0-9a-fA-F]{6}([0-9a-fA-F]{2})?$/';

    public function __construct(
        public readonly string $key,
        public string $title,
        public ?string $description,
        public ?string $defaultValue,
        public readonly bool $editable,
        public readonly bool $isSensitive,
        /** Optional palette of allowed hex colors. Null allows any color. */
        public ?array $palette = null,
        /** Whether to accept alpha channel (#rrggbbaa). */
        public bool $allowAlpha = false,
        public array $rules = [],
    ) {
        $this->type = 'color';
        $this->loadValue();
        parent::__construct();
    }

    protected function loadValue(): void
    {
        $raw = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;
        $this->value = (is_string($raw) || is_null($raw)) ? $raw : $this->defaultValue;
    }

    public function setValue($value): static
    {
        if ($value === $this->value) {
            return $this;
        }

        return parent::setValue($value);
    }

    protected function validate(): void
    {
        parent::validate();

        if (!$this->validState || $this->value === null) {
            return;
        }

        $pattern = $this->allowAlpha ? self::HEX_ALPHA_PATTERN : self::HEX_PATTERN;

        if (!preg_match($pattern, $this->value)) {
            $format = $this->allowAlpha ? '#rrggbb or #rrggbbaa' : '#rrggbb';
            $this->errors[] = "Color must be a valid hex value ({$format}).";
            $this->validState = false;
            return;
        }

        if ($this->palette !== null) {
            $normalized = array_map('strtolower', $this->palette);
            $compareValue = strtolower(substr($this->value, 0, 7));
            if (!in_array($compareValue, $normalized, true)) {
                $this->errors[] = 'Color is not in the allowed palette.';
                $this->validState = false;
            }
        }
    }

    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'palette'     => $this->palette,
            'allow_alpha' => $this->allowAlpha,
        ]);
    }
}
