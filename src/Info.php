<?php

declare(strict_types=1);

namespace Oulaa\Settings;

/**
 * Static informational block displayed inline with settings.
 *
 * Not a real setting — has no value, no validation, no persistence.
 * Use it to add headings, notices, or contextual information between
 * settings on the page.
 *
 * @extends Setting<null>
 */
class Info extends Setting
{
    public null $value;

    public function __construct(
        public readonly string $key,
        public string $title,
        public ?string $description,
        public array $rules = [],
    ) {
        $this->type = 'info';
        $this->value = null;
        parent::__construct();
    }

    public bool $editable = false;
    public bool $isSensitive = false;
    public null $defaultValue = null;

    protected function loadValue(): void
    {
        // No-op — Info has no stored value.
    }

    public function setValue($value): static
    {
        return $this;
    }

    protected function validate(): void
    {
        $this->validState = true;
        $this->errors = [];
    }

    public function toUnsafeArray(): array
    {
        return [
            'key'         => $this->key,
            'title'       => $this->title,
            'description' => $this->description,
            'type'        => $this->type,
            'is_editable' => false,
            'is_sensitive' => false,
        ];
    }
}
