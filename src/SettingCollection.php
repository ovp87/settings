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

    public function __construct(Setting ...$settings)
    {
        foreach ($settings as $setting) {
            if (isset($this->settings[$setting->key])) {
                throw new \InvalidArgumentException("Duplicate setting key '{$setting->key}'.");
            }
            $this->settings[$setting->key] = $setting;
            // Pre-populate errors so the shape is consistent before any setValues() call.
            // Without this, $errors starts as [] (array) and only becomes {key: []} after
            // setValues() runs, which causes frontend code to see undefined for error keys.
            $this->errors[$setting->key] = [];
        }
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
     * Note: this method resets $this->errors at the start of each call so
     * that stale errors from a previous setValues() attempt are not carried
     * forward. This differs from setValue(), which only sets errors for the
     * single key it touches. Keep this in mind if you mix both methods on the
     * same collection instance — a subsequent setValues() call will clear any
     * per-key errors written by earlier setValue() calls.
     */
    public function setValues(array $keyValuePairs): static
    {
        $this->errors = [];

        foreach ($this->settings as $key => $setting) {
            $this->saved = false;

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
     * Persist all editable settings. Throws if the collection has validation errors —
     * call hasErrors() first, or check $this->errors after setValues()/parseRequest().
     *
     * Recommended controller pattern:
     *
     *   $collection->parseRequest();
     *   if (! $collection->hasErrors()) {
     *       $collection->save();
     *   }
     *   return response()->json($collection->toUnsafeArray());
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
            foreach ($this->settings as $setting) {
                if ($setting->editable) {
                    // Setting::save() is deliberately defensive — it re-checks editable
                    // and validState so individual settings can be saved standalone
                    // without a collection. The hasErrors() guard above is the primary
                    // gate; these inner checks are a safety net for standalone callers.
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

        return [
            'settings' => $settings,
            'errors' => $this->errors,
            'saved' => $this->saved,
        ];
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
