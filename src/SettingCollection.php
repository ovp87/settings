<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Repositories\SettingRepository;
use Oulaa\Settings\Combobox;
use Throwable;

class SettingCollection implements Arrayable
{
    private(set) array $settings = [];
    private(set) array $errors = [];
    private(set) bool $saved = false;

    /** @var array Layout descriptors for frontend rendering */
    private array $layout = [];

    public function __construct(Setting ...$settings)
    {
        foreach ($settings as $setting) {
            $this->registerSetting($setting);
        }

        // Build a flat layout when constructed directly with settings
        $this->layout = array_map(
            fn(Setting $s) => ['type' => 'setting', 'key' => $s->key],
            array_values($this->settings)
        );
    }

    /**
     * Create a collection from a mix of Settings and Groups.
     */
    public static function fromItems(Setting|Group ...$items): self
    {
        $instance = new self();

        foreach ($items as $item) {
            if ($item instanceof Setting) {
                $instance->registerSetting($item);
                $instance->layout[] = ['type' => 'setting', 'key' => $item->key];
            } elseif ($item instanceof Group) {
                foreach ($item->flattenSettings() as $setting) {
                    $instance->registerSetting($setting);
                }
                $instance->layout[] = $item->toArray();
            }
        }

        return $instance;
    }

    private function registerSetting(Setting $setting): void
    {
        if (isset($this->settings[$setting->key])) {
            throw new \InvalidArgumentException("Duplicate setting key '{$setting->key}'.");
        }
        $this->settings[$setting->key] = $setting;
        $this->errors[$setting->key] = [];
    }

    /**
     * Check whether a setting is currently visible based on its condition.
     */
    public function isVisible(string $key): bool
    {
        $setting = $this->settings[$key] ?? null;
        if ($setting === null || $setting->condition === null) {
            return true;
        }

        $dependsOn = $setting->condition->key;
        if (! isset($this->settings[$dependsOn])) {
            return true;
        }

        return $setting->condition->evaluate($this->settings[$dependsOn]->value);
    }

    public function setValue(string $key, $value): static
    {
        if (! isset($this->settings[$key])) {
            throw new \InvalidArgumentException('Setting ' . $key . ' does not exist.');
        }

        try {
            $this->settings[$key]->setValue($value);
        } catch (InvalidSettingState $e) {
            $this->settings[$key]->validState = false;
            $this->settings[$key]->errors = [$e->getMessage()];
        }

        // Clear then re-populate only this key so stale errors from prior calls
        // on other keys are never mixed in with this key's fresh result.
        $this->errors[$key] = $this->settings[$key]->errors;
        $this->saved = false;

        return $this;
    }

    /**
     * Apply a batch of key → value pairs to the collection in one call.
     *
     * Settings with unmet conditions are skipped — they keep their current
     * value and are not validated, matching the "invisible = not submitted" UX.
     */
    public function setValues(array $keyValuePairs): static
    {
        $this->errors = [];

        foreach ($this->settings as $key => $setting) {
            $this->saved = false;

            // Skip invisible settings — treat them as if they weren't in the request
            if (! $this->isVisible($key)) {
                $setting->validState = true;
                $setting->errors = [];
                $this->errors[$key] = [];
                continue;
            }

            if (array_key_exists($key, $keyValuePairs)) {
                try {
                    $setting->setValue($keyValuePairs[$key]);
                } catch (InvalidSettingState $e) {
                    $setting->validState = false;
                    $setting->errors = [$e->getMessage()];
                }
            } else {
                // Only call onAbsentFromRequest() for editable settings — non-editable
                // settings cannot be changed by a request payload in any form.
                if ($setting->editable) {
                    $setting->onAbsentFromRequest();
                }
            }

            $this->errors[$key] = $setting->errors;
        }

        return $this;
    }

    public function hasErrors(): bool
    {
        return ! empty(array_filter($this->errors));
    }

    /**
     * Persist all editable, visible settings.
     *
     * @throws InvalidSettingState when validation errors are present
     * @throws Throwable on database failure
     */
    public function save(): static
    {
        if ($this->hasErrors()) {
            throw new InvalidSettingState('Cannot save: collection has validation errors.');
        }

        DB::transaction(function () {
            /** @var Setting $setting */
            foreach ($this->settings as $key => $setting) {
                if ($setting->editable && $this->isVisible($key)) {
                    $setting->save();
                }
            }
        });

        $this->saved = true;

        // Flush the in-memory repository cache so subsequent reads in the same
        // request/process see the freshly persisted values rather than stale ones.
        app(SettingRepository::class)->flush();

        return $this;
    }

    /** Returns all settings, with sensitive ones redacted (value/default nulled, type-specific keys omitted). */
    public function toArray(): array
    {
        return $this->serialize(fn(Setting $s) => $s->toArray());
    }

    /**
     * Use this to explicitly return all settings, including the ones flagged as sensitive.
     */
    public function toUnsafeArray(): array
    {
        return $this->serialize(fn(Setting $s) => $s->toUnsafeArray());
    }

    private function serialize(callable $serializer): array
    {
        $settings = [];
        foreach ($this->settings as $setting) {
            $result = $serializer($setting);
            if ($result !== null) {
                $settings[$setting->key] = $result;
            }
        }

        $data = [
            'settings' => $settings,
            'errors' => $this->errors,
            'saved' => $this->saved,
        ];

        if (! empty($this->layout)) {
            $data['layout'] = $this->layout;
        }

        return $data;
    }

    /**
     * Parse the incoming request and set values on this collection.
     *
     * @see SettingRequestParser for parsing details
     */
    public function parseRequest(?Request $request = null): static
    {
        $incoming = new SettingRequestParser($request ?? request())->parse();

        // Filter to registered setting keys before passing to setValues().
        // This prevents framework parameters (_token, _method, etc.) from
        // accidentally colliding with a setting key.
        $filtered = array_intersect_key($incoming, $this->settings);

        return $this->setValues($filtered);
    }

    /**
     * Execute the search handler for a Combobox setting.
     *
     * @return EnumOption[]
     * @throws \InvalidArgumentException if the key doesn't exist or isn't a Combobox
     */
    public function search(string $key, string $query): array
    {
        if (!isset($this->settings[$key])) {
            throw new \InvalidArgumentException("Setting '{$key}' does not exist.");
        }

        $setting = $this->settings[$key];
        if (!$setting instanceof Combobox) {
            throw new \InvalidArgumentException("Setting '{$key}' is not a Combobox.");
        }

        return $setting->search($query);
    }
}
