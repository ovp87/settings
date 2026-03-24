<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Repositories\SettingRepository;

/**
 * Searchable single-select setting backed by a combobox/autocomplete UI.
 *
 * Supports two modes:
 *
 * 1. **Static options** — pass an `$options` array; filtering happens client-side.
 * 2. **Server search** — register an `onSearch()` callback and a `searchUrl`;
 *    the frontend debounces a GET request as the user types, and the callback
 *    returns matching EnumOption[]. Ideal for large datasets.
 *
 * Both modes can be combined: static options are shown initially, while
 * the search callback handles filtering when the user types.
 *
 * @extends Setting<?EnumOption>
 */
class Combobox extends Setting
{
    public ?EnumOption $value;

    protected ?Closure $searchHandler = null;

    /** @var ?string The URL the frontend calls to search (GET with ?query=). */
    protected ?string $searchUrl = null;

    public function __construct(
        public readonly string $key,
        public string $title,
        public ?string $description,
        public ?EnumOption $defaultValue,
        public readonly bool $editable,
        public readonly bool $isSensitive,
        /** @var EnumOption[] Static options (shown initially / used for client-side filter). */
        public array $options = [],
        public ?string $placeholder = null,
        public array $rules = [],
    ) {
        $this->type = 'combobox';

        $seen = [];
        foreach ($this->options as $option) {
            if (isset($seen[$option->value])) {
                throw new InvalidArgumentException(
                    "Duplicate option value '{$option->value}' in Combobox setting '{$this->key}'."
                );
            }
            $seen[$option->value] = true;
        }

        $this->loadValue();
        parent::__construct();
    }

    /**
     * Register a server-side search callback.
     *
     * The callback receives `(string $query, string $key)` and must return `EnumOption[]`.
     *
     * @param string $url  The URL the frontend will call (GET ?query=...).
     */
    public function onSearch(Closure $handler, string $url): static
    {
        $this->searchHandler = $handler;
        $this->searchUrl = $url;

        return $this;
    }

    /**
     * Execute the search callback. Called from your search route handler.
     *
     * @return EnumOption[]
     */
    public function search(string $query): array
    {
        if (!$this->searchHandler) {
            // Fall back to client-side filtering of static options
            $q = mb_strtolower($query);
            return array_values(array_filter($this->options, function (EnumOption $o) use ($q) {
                return str_contains(mb_strtolower($o->title), $q)
                    || str_contains(mb_strtolower($o->value), $q)
                    || ($o->description && str_contains(mb_strtolower($o->description), $q));
            }));
        }

        return ($this->searchHandler)($query, $this->key);
    }

    public function hasSearchHandler(): bool
    {
        return $this->searchHandler !== null;
    }

    protected function validate(): void
    {
        $validator = Validator::make(
            data: [$this->key => $this->value?->value],
            rules: [$this->key => $this->rules]
        );

        $this->validState = $validator->passes();
        $this->errors = $validator->errors()->all();
    }

    protected function loadValue(): void
    {
        $raw = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;

        if (is_array($raw) && array_key_exists('value', $raw) && array_key_exists('title', $raw)) {
            $resolved = $this->findOption($raw['value']);
            if ($resolved) {
                $this->value = $resolved;
            } else {
                // Option not in static list — reconstruct from stored data
                $this->value = new EnumOption($raw['value'], $raw['title'], $raw['description'] ?? null);
            }
        } elseif ($raw instanceof EnumOption) {
            $this->value = $raw;
        } elseif (is_string($raw)) {
            $resolved = $this->findOption($raw);
            if ($resolved) {
                $this->value = $resolved;
            } else {
                // Bare string with no title info — use the value as title
                $this->value = new EnumOption($raw, $raw, null);
            }
        } else {
            $this->value = null;
        }
    }

    public function setValue(mixed $value): static
    {
        $value = $this->castInputValue($value);

        $normalized = match (true) {
            is_null($value) => null,
            is_string($value) => $this->resolveOrCreate($value),
            $value instanceof EnumOption => $value,
            default => throw new InvalidSettingState(
                "Setting '{$this->key}' expects a string, EnumOption, or null"
            ),
        };

        if ($normalized?->value === $this->value?->value) {
            return $this;
        }

        if (!$this->editable) {
            throw new InvalidSettingState("Cannot modify non-editable setting: {$this->key}");
        }

        $this->value = $normalized;
        $this->validate();
        return $this;
    }

    /**
     * Try to find the option in the static list. If not found and we have a
     * search handler, accept the value (the search handler already validated
     * it on the frontend). If neither, throw.
     */
    private function resolveOrCreate(string $value): EnumOption
    {
        $found = $this->findOption($value);
        if ($found) {
            return $found;
        }

        // With a search handler, options come from the server dynamically —
        // the static list won't contain them. Verify via the handler.
        if ($this->searchHandler) {
            $results = ($this->searchHandler)($value, $this->key);
            foreach ($results as $option) {
                if ($option->value === $value) {
                    return $option;
                }
            }

            // Search handler did not confirm this value — reject it.
            throw new InvalidSettingState("'{$value}' is not a valid option for setting '{$this->key}'");
        }

        throw new InvalidSettingState("'{$value}' is not a valid option for setting '{$this->key}'");
    }

    private function findOption(string $value): ?EnumOption
    {
        foreach ($this->options as $option) {
            if ($option->value === $value) {
                return $option;
            }
        }
        return null;
    }

    protected function persist(): void
    {
        app(SettingRepository::class)->updateOrCreate(
            $this->key,
            $this->value?->value,
            $this->type,
        );
    }

    protected function serializeValue(): mixed
    {
        return $this->value?->toArray();
    }

    protected function serializeDefaultValue(): mixed
    {
        return $this->defaultValue?->toArray();
    }

    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'options'     => array_map(fn(EnumOption $o) => $o->toArray(), $this->options),
            'placeholder' => $this->placeholder,
            'search_url'  => $this->searchUrl,
        ]);
    }
}
