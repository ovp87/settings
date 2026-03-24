<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use InvalidArgumentException;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Repositories\SettingRepository;

/**
 * Multiple-choice setting backed by checkboxes.
 *
 * Stores an array of selected option value strings.
 * Supports optional min/max selection count constraints.
 *
 * @extends Setting<array>
 */
class MultiSelect extends Setting
{
    /** @var string[] */
    public array $value;

    public function __construct(
        public readonly string $key,
        public string $title,
        public ?string $description,
        /** @var string[] Default selected values (value strings, not EnumOption objects). */
        public array $defaultValue,
        public readonly bool $editable,
        public readonly bool $isSensitive,
        /** @var EnumOption[] */
        public array $options,
        /** Minimum number of selections required (null = no minimum). */
        public ?int $minSelections = null,
        /** Maximum number of selections allowed (null = no limit). */
        public ?int $maxSelections = null,
        public array $rules = [],
    ) {
        $this->type = 'multi_select';

        // Validate no duplicate option values.
        $seen = [];
        foreach ($this->options as $option) {
            if (isset($seen[$option->value])) {
                throw new InvalidArgumentException(
                    "Duplicate option value '{$option->value}' in MultiSelect setting '{$this->key}'."
                );
            }
            $seen[$option->value] = true;
        }

        if ($this->minSelections !== null && $this->maxSelections !== null && $this->minSelections > $this->maxSelections) {
            throw new InvalidArgumentException(
                "minSelections cannot be greater than maxSelections for setting '{$this->key}'."
            );
        }

        $this->loadValue();
        parent::__construct();
    }

    protected function loadValue(): void
    {
        $raw = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;
        $this->value = is_array($raw) ? $this->filterValidValues($raw) : $this->defaultValue;
    }

    public function setValue($value): static
    {
        $value = $this->castInputValue($value);

        if (!is_array($value) && !is_null($value)) {
            throw new InvalidSettingState(
                "Setting '{$this->key}' expects an array of values."
            );
        }

        $normalized = is_array($value) ? array_values($value) : [];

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

        // Check all values are valid options
        $validValues = array_map(fn(EnumOption $o) => $o->value, $this->options);
        foreach ($this->value as $v) {
            if (!in_array($v, $validValues, true)) {
                $this->errors[] = "'{$v}' is not a valid option.";
                $this->validState = false;
            }
        }

        // Check selection count constraints
        $count = count($this->value);
        if ($this->minSelections !== null && $count < $this->minSelections) {
            $this->errors[] = "At least {$this->minSelections} option(s) must be selected.";
            $this->validState = false;
        }
        if ($this->maxSelections !== null && $count > $this->maxSelections) {
            $this->errors[] = "At most {$this->maxSelections} option(s) may be selected.";
            $this->validState = false;
        }

        // Run any additional Laravel rules against the array
        if (!empty($this->rules)) {
            $validator = \Illuminate\Support\Facades\Validator::make(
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
            'options'        => array_map(fn(EnumOption $o) => $o->toArray(), $this->options),
            'min_selections' => $this->minSelections,
            'max_selections' => $this->maxSelections,
        ]);
    }

    /**
     * Filter stored values to only include currently valid options.
     */
    private function filterValidValues(array $raw): array
    {
        $validValues = array_map(fn(EnumOption $o) => $o->value, $this->options);
        return array_values(array_filter($raw, fn($v) => in_array($v, $validValues, true)));
    }
}
