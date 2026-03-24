<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Repositories\SettingRepository;

/**
 * Free-form tag input setting.
 *
 * Stores an array of unique string tags. Supports optional min/max count
 * constraints and an optional suggestions list for autocomplete.
 *
 * When `$suggestions` are provided, a dropdown appears as the user types.
 * With `$allowCustom = true` (default), the user can also create tags
 * not in the suggestion list. Set `$allowCustom = false` to restrict
 * selection to suggestions only.
 *
 * @extends Setting<string[]>
 */
class Tags extends Setting
{
    /** @var string[] */
    public array $value;

    public function __construct(
        public readonly string $key,
        public string $title,
        public ?string $description,
        /** @var string[] */
        public array $defaultValue = [],
        public readonly bool $editable = true,
        public readonly bool $isSensitive = false,
        public ?string $placeholder = null,
        public ?int $minTags = null,
        public ?int $maxTags = null,
        /** @var EnumOption[] Suggested tags shown in a dropdown as the user types. */
        public array $suggestions = [],
        /** When false, only values from $suggestions are accepted. */
        public bool $allowCustom = true,
        public array $rules = [],
    ) {
        $this->type = 'tags';

        if ($this->minTags !== null && $this->maxTags !== null && $this->minTags > $this->maxTags) {
            throw new InvalidArgumentException(
                "minTags cannot be greater than maxTags for setting '{$this->key}'."
            );
        }

        // Validate no duplicate suggestion values.
        $seen = [];
        foreach ($this->suggestions as $suggestion) {
            if (isset($seen[$suggestion->value])) {
                throw new InvalidArgumentException(
                    "Duplicate suggestion value '{$suggestion->value}' in Tags setting '{$this->key}'."
                );
            }
            $seen[$suggestion->value] = true;
        }

        $this->loadValue();
        parent::__construct();
    }

    protected function loadValue(): void
    {
        $raw = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;
        $this->value = is_array($raw) ? array_values(array_unique(array_filter($raw, 'is_string'))) : $this->defaultValue;
    }

    public function setValue($value): static
    {
        $value = $this->castInputValue($value);

        if (!is_array($value) && !is_null($value)) {
            throw new InvalidSettingState(
                "Setting '{$this->key}' expects an array of strings."
            );
        }

        $normalized = is_array($value)
            ? array_values(array_unique(array_filter(
                array_map(fn($v) => is_string($v) ? trim($v) : null, $value),
                fn($v) => $v !== null && $v !== ''
            )))
            : [];

        if ($normalized === $this->value) {
            return $this;
        }

        if (!$this->editable) {
            throw new InvalidSettingState("Cannot modify non-editable setting: {$this->key}");
        }

        $this->value = $normalized;
        $this->validate();

        return $this;
    }

    protected function validate(): void
    {
        $this->validState = true;
        $this->errors = [];

        // When custom tags are disallowed, every tag must be in the suggestions list.
        if (!$this->allowCustom && !empty($this->suggestions)) {
            $allowed = array_map(fn(EnumOption $o) => $o->value, $this->suggestions);
            foreach ($this->value as $tag) {
                if (!in_array($tag, $allowed, true)) {
                    $this->errors[] = "'{$tag}' is not an allowed tag.";
                    $this->validState = false;
                }
            }
        }

        $count = count($this->value);

        if ($this->minTags !== null && $count < $this->minTags) {
            $this->errors[] = "At least {$this->minTags} tag(s) required.";
            $this->validState = false;
        }

        if ($this->maxTags !== null && $count > $this->maxTags) {
            $this->errors[] = "At most {$this->maxTags} tag(s) allowed.";
            $this->validState = false;
        }

        if (!empty($this->rules)) {
            $validator = Validator::make(
                [$this->key => $this->value],
                [$this->key => $this->rules],
            );
            if ($validator->fails()) {
                $this->validState = false;
                $this->errors = array_merge($this->errors, $validator->errors()->all());
            }
        }
    }

    protected function serializeValue(): mixed
    {
        return $this->value;
    }

    protected function serializeDefaultValue(): mixed
    {
        return $this->defaultValue;
    }

    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'placeholder'  => $this->placeholder,
            'min_tags'     => $this->minTags,
            'max_tags'     => $this->maxTags,
            'suggestions'  => array_map(fn(EnumOption $o) => $o->toArray(), $this->suggestions),
            'allow_custom' => $this->allowCustom,
        ]);
    }
}
