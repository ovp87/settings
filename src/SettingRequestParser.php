<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Illuminate\Http\Request;

class SettingRequestParser
{
    public function __construct(protected Request $request) {}

    /**
     * Returns a flat key→value array ready to pass to SettingCollection::setValues().
     * Handles both regular JSON and multipart/form-data (file uploads).
     */
    public function parse(): array
    {
        $settingsJson = $this->request->input('settings');

        if ($settingsJson && (is_array($settingsJson) || (is_string($settingsJson) && json_validate($settingsJson)))) {
            return $this->parseFormData($settingsJson);
        }

        return $this->parseJson();
    }

    private function parseFormData(mixed $settingsJson): array
    {
        $incoming = is_string($settingsJson)
            ? json_decode($settingsJson, true)
            : $settingsJson;

        // Guard against valid-but-non-object JSON ("null", "true", "123", etc.)
        // which json_validate() accepts but cannot produce a usable key→value map.
        if (!is_array($incoming)) {
            return [];
        }

        foreach ($this->request->allFiles() as $key => $uploadedFiles) {
            $existing = isset($incoming[$key]) ? array_values((array) $incoming[$key]) : [];
            $incoming[$key] = [...$existing, ...array_values((array) $uploadedFiles)];
        }

        return $incoming;
    }

    private function parseJson(): array
    {
        $incoming = $this->request->all();
        unset($incoming['settings']);
        return $incoming;
    }
}
