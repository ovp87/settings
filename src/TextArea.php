<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Oulaa\Settings\Repositories\SettingRepository;

/** @extends Setting<?string> */
class TextArea extends Setting
{
    public ?string $value;

    public function __construct(
        /** the key you'd use to look up this specific setting */
        public readonly string $key,
        /** a human-readable title describing this setting */
        public string $title,
        /** An optional human-readable description of what this setting governs */
        public ?string $description,
        /** The default value of this setting, if nothing else is defined */
        public ?string $defaultValue,
        /** Governs if this setting should be editable in a backend setting */
        public readonly bool $editable,
        /**
         * Determines if this setting should be included when returning the setting to the frontend,
         * examples of this that should be considered sensitive might be third party api credentials etc.
         */
        public readonly bool $isSensitive,
        public ?string $placeholder = null,
        /** Number of visible text rows in textarea (default 4) */
        public ?int $rows = null,
        /** Maximum character length (null = no limit, will update validation rules automatically) */
        public ?int $maxLength = null,
        /**
         * An array of laravel validation rules,
         * that are run whenever you attempt to save a new value to this setting in the backend.
         */
        public array $rules = [
            'nullable',
            'string'
        ],
    ){
        $this->type = 'text_area';

        if ($this->maxLength !== null) {
            $this->rules = array_filter($this->rules, fn($rule) => !str_starts_with((string)$rule, 'max:'));
            $this->rules[] = "max:{$this->maxLength}";
        }

        $this->loadValue();
        parent::__construct();
    }

    protected function loadValue(): void
    {
        $rawValue = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;
        $this->value = (is_string($rawValue) || is_null($rawValue)) ? $rawValue : $this->defaultValue;
    }

    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'placeholder' => $this->placeholder,
            'rows' => $this->rows,
            'max_length' => $this->maxLength,
        ]);
    }
}
