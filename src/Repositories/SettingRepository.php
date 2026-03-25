<?php

declare(strict_types=1);

namespace Oulaa\Settings\Repositories;

use Illuminate\Support\Collection;
use InvalidArgumentException;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Exceptions\SettingConfigurationException;
use Oulaa\Settings\Models\Setting;
use Illuminate\Database\Eloquent\Model;

class SettingRepository
{
    protected Collection $rawSettings;
    protected bool $loaded = false;

    public function __construct()
    {
        $this->rawSettings = new Collection();
    }
    protected ?string $resolvedModelClass = null;
    protected ?bool $casted = null;

    protected function ensureLoaded(): void
    {
        if (!$this->loaded) {
            $this->rawSettings = $this->makeModel()->get();
            $this->loaded = true;
        }
    }

    /**
     * Discard the in-memory cache so the next read re-queries the database.
     * Call this after saving settings, or in long-running processes (Octane,
     * queue workers) where the singleton persists across requests.
     */
    public function flush(): void
    {
        $this->loaded = false;
        $this->rawSettings = collect();
    }

    protected function makeModel(): Model
    {
        if ($this->resolvedModelClass === null) {
            $modelClass = config('oulaa.setting_model', Setting::class);

            if (!class_exists($modelClass)) {
                throw new InvalidArgumentException("setting_model class '{$modelClass}' does not exist");
            }

            $instance = new $modelClass();

            if (!$instance instanceof Model) {
                throw new InvalidArgumentException('setting_model must be an eloquent model');
            }

            $this->resolvedModelClass = $modelClass;
        }

        return new $this->resolvedModelClass();
    }

    protected function isCasted(): bool
    {
        if ($this->casted === null) {
            $this->casted = array_key_exists('value', $this->makeModel()->getCasts() ?? []);
        }

        return $this->casted;
    }

    public function findByKey(string $key): ?Model
    {
        $this->ensureLoaded();
        return $this->rawSettings->where('key', $key)->first();
    }

    /**
     * Get a setting's value by key, with an optional default.
     *
     * Returns the stored value if it exists, otherwise the provided default.
     * The default is NOT pulled from the Setting definition — you must supply
     * it here. This keeps the read API decoupled from the settings page config.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->getValueByKey($key);

        return $value !== null ? $value : $default;
    }

    public function getValueByKey(string $key): mixed
    {
        $setting = $this->findByKey($key);

        if (!$setting) {
            return null;
        }

        // If the model casts 'value', Eloquent already decoded it — don't double-decode.
        return $this->isCasted() ? $setting->value : $this->decodeValue($setting->value);
    }

    protected function decodeValue(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        // The column contract is: values are always stored via json_encode().
        // A bare scalar string that json_decode() treats as valid JSON (e.g. "null",
        // "true", "123") must still be returned as-is when it was never a JSON
        // structure. Only decode strings that look like encoded values: those starting
        // with '"' (json_encode'd string), '[' (array), '{' (object), or the exact
        // tokens null/true/false that json_encode produces for those PHP scalars.
        $firstChar = $value[0] ?? '';
        if (!in_array($firstChar, ['"', '[', '{'], true) &&
            !in_array($value, ['null', 'true', 'false'], true) &&
            !is_numeric($value)) {
            return $value;
        }

        $decoded = json_decode($value, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }

        return $value;
    }

    /**
     * @throws SettingConfigurationException when the stored type does not match the expected type (data corruption or code mismatch)
     */
    public function updateOrCreate(string $key, #[\SensitiveParameter] $value, $type): Model
    {
        $existing = $this->findByKey($key);

        if ($existing) {
            if ($existing->type !== $type) {
                throw new SettingConfigurationException("key '{$key}' has stored type '{$existing->type}', cannot save as '{$type}'");
            }

            $existing->value = $this->isCasted() ? $value : json_encode($value);

            if ($existing->isDirty()) {
                $existing->save();
            }

            return $existing;
        }

        return $this->create($key, $value, $type);
    }

    protected function create(string $key, #[\SensitiveParameter] $value, string $type): Model
    {
        $newModel = $this->makeModel()->create([
            'key' => $key,
            'value' => $this->isCasted() ? $value : json_encode($value),
            'type' => $type,
        ]);

        // Keep the in-memory collection in sync so subsequent reads within the
        // same request don't miss a freshly created setting.
        $this->rawSettings->push($newModel);

        return $newModel;
    }
}
