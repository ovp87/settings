# oulaa/settings

A Laravel package for defining, persisting, and rendering user-configurable settings with built-in Vue 3 components.

Settings are defined in PHP, stored in a single database table, and automatically rendered as interactive form controls on the frontend. Each setting type handles its own validation, serialization, and UI.

---

## Requirements

- PHP 8.4+
- Laravel 12+
- Vue 3 (for frontend components)

---

## Installation

```bash
composer require oulaa/settings
```

Publish and run the migration:

```bash
php artisan vendor:publish --tag=migrations
php artisan migrate
```

Publish the config (optional — only needed if you want to swap the model):

```bash
php artisan vendor:publish --tag=config
```

Publish the Vue components:

```bash
php artisan vendor:publish --tag=vue-components
```

This copies the components to `resources/js/vendor/oulaa/settings/`. Re-run with `--force` to pull in updates after upgrading the package.

---

## Basic Usage

Define your settings in a controller or service:

```php
use Oulaa\Settings\SettingsService;
use Oulaa\Settings\Boolean;
use Oulaa\Settings\Text;

// GET — load and pass to frontend
Route::get('/settings', function (SettingsService $service) {
    return inertia('Settings')->with(
        $service->make(
            new Boolean(key: 'notifications', title: 'Email notifications', ...),
            new Text(key: 'site_name', title: 'Site name', ...),
        )->toUnsafeArray()
    );
});

// POST — parse, validate, save
Route::post('/settings', function (Request $request, SettingsService $service) {
    $collection = $service->make(...mySettings())
        ->parseRequest($request);

    if (!$collection->hasErrors()) {
        $collection->save();
    }

    return response()->json(
        $collection->toUnsafeArray(),
        $collection->hasErrors() ? 422 : 200
    );
});
```

`toUnsafeArray()` returns all settings including sensitive ones. `toArray()` returns only non-sensitive settings. See [Sensitive Settings](#sensitive-settings) for details.

---

## Common Parameters

All setting types share these constructor parameters:

| Parameter | Type | Description |
|---|---|---|
| `key` | `string` | Unique identifier. Used as the database key and the HTML field name. |
| `title` | `string` | Human-readable label shown in the UI. |
| `description` | `?string` | Optional helper text shown below the field. |
| `defaultValue` | varies | Value used when no stored value exists. |
| `editable` | `bool` | If `false`, the setting cannot be changed via a request — only via direct PHP code. |
| `isSensitive` | `bool` | If `true`, the setting is excluded from `toArray()` but included in `toUnsafeArray()`. Use for API keys and other values that should not reach customer-facing endpoints. |
| `rules` | `array` | Standard Laravel validation rules run on every save. |

---

## Setting Types

### Boolean

A toggle switch. Stored as `true` / `false`.

```php
new Boolean(
    key: 'maintenance_mode',
    title: 'Maintenance mode',
    description: 'Prevent all non-admin access.',
    defaultValue: false,
    editable: true,
    isSensitive: false,
    rules: ['boolean'],
)
```

**Always send an explicit value.** The included Vue component always sends `true` or `false` in the JSON payload, so no special handling is needed. If you are building your own form, ensure the boolean key is always present in the request — an absent key is treated as "no change", not `false`. The standard HTML approach is a hidden input paired with the checkbox:

```html
<input type="hidden" name="my_setting" value="0">
<input type="checkbox" name="my_setting" value="1">
```

---

### Text

A single-line text input. Stored as a string.

```php
new Text(
    key: 'site_name',
    title: 'Site name',
    description: null,
    defaultValue: 'My App',
    editable: true,
    isSensitive: false,
    placeholder: 'Your site name',
    maxLength: 100,              // optional, updates validation automatically
    rules: ['string', 'required'],
)
```

| Extra parameter | Type | Default | Description |
|---|---|---|---|
| `placeholder` | `?string` | `null` | Input placeholder text. |
| `maxLength` | `?int` | `null` | Automatically adds a `max:N` rule and exposes `max_length` to the frontend. |

Default rules: `['string', 'max:255']`. Specifying `maxLength` replaces the `max:` rule.

---

### TextArea

A multi-line text input. Otherwise identical to `Text`.

```php
new TextArea(
    key: 'bio',
    title: 'About me',
    description: 'Shown on your public profile.',
    defaultValue: null,
    editable: true,
    isSensitive: false,
    placeholder: 'Tell us about yourself...',
    rows: 6,
    maxLength: 500,
    rules: ['string'],
)
```

| Extra parameter | Type | Default | Description |
|---|---|---|---|
| `placeholder` | `?string` | `null` | Textarea placeholder text. |
| `rows` | `?int` | `null` | Number of visible rows (HTML `rows` attribute). |
| `maxLength` | `?int` | `null` | Automatically adds a `max:N` rule. |

Default rules: `['string']`.

---

### IntRange

An integer slider with a fixed min/max range. Stored as an integer.

```php
new IntRange(
    key: 'max_team_size',
    title: 'Maximum team size',
    description: null,
    min: 1,
    max: 50,
    defaultValue: 10,
    editable: true,
    isSensitive: false,
    minLabel: '1 person',   // optional label shown at the slider's left edge
    maxLabel: '50 people',  // optional label shown at the slider's right edge
    rules: [],
)
```

| Extra parameter | Type | Default | Description |
|---|---|---|---|
| `min` | `int` | required | Minimum allowed value. |
| `max` | `int` | required | Maximum allowed value. |
| `minLabel` | `?string` | `null` | Label rendered at the low end of the slider. |
| `maxLabel` | `?string` | `null` | Label rendered at the high end of the slider. |

`integer`, `min:N`, and `max:N` rules are added automatically. You cannot override them — any `min:`, `max:`, or `between:` rules you pass will be stripped and replaced.

---

### FloatRange

A decimal slider with step control. Stored as a float.

```php
new FloatRange(
    key: 'tax_rate',
    title: 'Tax rate',
    description: null,
    min: 0.0,
    max: 1.0,
    defaultValue: 0.2,
    editable: true,
    isSensitive: false,
    step: 0.05,             // submitted values must land on step intervals from min
    minLabel: '0%',
    maxLabel: '100%',
    rules: [],
)
```

| Extra parameter | Type | Default | Description |
|---|---|---|---|
| `min` | `float` | required | Minimum allowed value. |
| `max` | `float` | required | Maximum allowed value. |
| `step` | `float` | `0.01` | Step increment. The validator enforces that submitted values are multiples of step from min. |
| `minLabel` | `?string` | `null` | Label at the low end. |
| `maxLabel` | `?string` | `null` | Label at the high end. |

`numeric`, `min:N`, `max:N`, and a step validator are added automatically.

---

### Enum

A single-select dropdown. Value is stored as an `EnumOption` (serialized as `{value, title, description}`).

```php
new Enum(
    key: 'theme',
    title: 'Colour theme',
    description: null,
    defaultValue: null,
    editable: true,
    isSensitive: false,
    options: [
        new EnumOption('light', 'Light', 'A bright, clean look'),
        new EnumOption('dark', 'Dark', 'Easy on the eyes'),
        new EnumOption('system', 'System', 'Follow OS preference'),
    ],
    rules: [],
)
```

`EnumOption` takes `(string $value, string $title, ?string $description)`. The `value` string is what gets stored and compared; `title` and `description` are display-only.

**Duplicate option values** throw `InvalidArgumentException` at construction time.

**Stored value resolution:** When loading from the database, the stored `value` string is matched against the current `$options` array. If the stored value no longer exists in the options (e.g. after you rename or remove an option), the setting falls back to `defaultValue` and logs a warning. This means you can safely rename option titles or descriptions without data corruption, but removing a value that users have selected will silently reset those users to the default.

---

### File

File upload with optional MIME type filtering, file count, and size limits. Value is stored as a JSON array of file metadata; actual files live wherever your `onUpload` handler puts them.

```php
new File(
    key: 'avatar',
    title: 'Profile photo',
    description: 'Accepted: JPEG, PNG, WebP. Max 5MB.',
    defaultValue: null,
    editable: true,
    isSensitive: false,
    accept: ['image/jpeg', 'image/png', 'image/webp'],
    maxFiles: 1,
    maxSize: 5 * 1024 * 1024,   // 5MB in bytes; null = no limit
    rules: [],
)->onUpload(function (UploadedFile $file, string $key): StoredFile {
    $path = $file->store('avatars', 'public');
    return new StoredFile(
        path: $path,
        originalName: $file->getClientOriginalName(),
        mime: $file->getMimeType(),
        size: $file->getSize(),
    );
})->onDelete(function (StoredFile $file, string $key): void {
    Storage::disk('public')->delete($file->path);
})->onUrl(function (StoredFile $file, string $key): string {
    return Storage::disk('public')->url($file->path);
})
```

#### File callbacks

All three callbacks are optional, but `onUpload` is required whenever a user submits new files. Submitting files without a registered handler throws a `RuntimeException` immediately.

| Callback | Signature | Purpose |
|---|---|---|
| `onUpload` | `(UploadedFile $file, string $key): StoredFile` | Stores the file and returns its metadata. Called once per file, in order. |
| `onDelete` | `(StoredFile $file, string $key): void` | Deletes the file when it is removed by the user. Deferred until after the DB transaction commits, so a rollback will not delete files still referenced in the database. |
| `onUrl` | `(StoredFile $file, string $key): string\|array` | Generates a public URL (or named URL map) for the file at serialisation time. Prefer this over embedding a URL in `StoredFile` from `onUpload`, so URLs always reflect the current `APP_URL` rather than one frozen at upload time. Return a `string` to set a single `url`; return an `array<string, string>` to set a named `urls` map (see [Multiple conversion URLs](#multiple-conversion-urls)). |

#### StoredFile

`StoredFile` is the value object returned by `onUpload` and stored in the database:

```php
new StoredFile(
    path: 'avatars/abc123.jpg',       // server-generated storage path
    originalName: 'my-photo.jpg',     // client-provided original filename
    mime: 'image/jpeg',               // server-detected MIME type
    size: 204800,                     // size in bytes
)
```

The `path` is the authoritative field used for file management. Never derive it from user-supplied input. The package verifies that any path submitted by the client (e.g. "keep this file") was previously stored by this same setting — arbitrary paths are silently rejected.

#### Example: Spatie Media Library

If your project uses [Spatie Media Library](https://spatie.be/docs/laravel-medialibrary), store the media UUID in `meta` so `onDelete` and `onUrl` can look up the `Media` record without needing the original model in scope.

```php
use Spatie\MediaLibrary\MediaCollections\Models\Media;

new File(
    key: 'avatar',
    title: 'Profile photo',
    description: 'Accepted: JPEG, PNG, WebP. Max 5MB.',
    defaultValue: null,
    editable: true,
    isSensitive: false,
    accept: ['image/jpeg', 'image/png', 'image/webp'],
    maxFiles: 1,
    maxSize: 5 * 1024 * 1024,
)->onUpload(function (UploadedFile $file, string $key) use ($user): StoredFile {
    $media = $user->addMedia($file)
        ->toMediaCollection('avatar');

    return new StoredFile(
        path: $media->getPath(),
        originalName: $media->file_name,
        mime: $media->mime_type,
        size: $media->size,
        meta: ['uuid' => $media->uuid],
    );
})->onDelete(function (StoredFile $file, string $key): void {
    Media::where('uuid', $file->meta['uuid'])->first()?->delete();
})->onUrl(function (StoredFile $file, string $key): string {
    return Media::where('uuid', $file->meta['uuid'])->first()?->getUrl() ?? '';
})
```

The `$user` is captured in `onUpload` where the model is already available. The delete and URL handlers look up the `Media` record by UUID from `$file->meta` — no model dependency required.

#### Multiple conversion URLs

When using Spatie's [media conversions](https://spatie.be/docs/laravel-medialibrary/working-with-media-library/defining-conversions) (e.g. for responsive images or device-targeted variants), return an associative array from `onUrl` instead of a string. The package will serialize it as a `urls` map rather than a single `url`:

```php
// In your model:
public function registerMediaConversions(?Media $media = null): void
{
    $this->addMediaConversion('mobile')->width(480)->nonQueued();
    $this->addMediaConversion('desktop')->width(1280)->nonQueued();
}

// In your setting definition:
->onUrl(function (StoredFile $file, string $key): array {
    $media = Media::where('uuid', $file->meta['uuid'])->first();
    return [
        'original' => $media?->getUrl() ?? '',
        'mobile'   => $media?->getUrl('mobile') ?? '',
        'desktop'  => $media?->getUrl('desktop') ?? '',
    ];
})
```

The serialised file will include a `urls` object instead of a `url` string:

```json
{
  "path": "...",
  "mime": "image/jpeg",
  "size": 204800,
  "original_name": "photo.jpg",
  "urls": {
    "original": "https://example.com/media/1/photo.jpg",
    "mobile":   "https://example.com/media/1/conversions/photo-mobile.jpg",
    "desktop":  "https://example.com/media/1/conversions/photo-desktop.jpg"
  }
}
```

> **Note:** If your conversions are queued (the default), they will not be ready immediately after upload. Use `->nonQueued()` on conversions used in settings, or handle the missing conversion gracefully with a fallback to `getUrl()`.


---

#### File-specific behaviour

**Absence from request:** A missing file key in the request means "no change" — existing files are kept. This matches the typical multipart form behaviour where a file input with no selection sends nothing. To remove all files, the frontend must send an explicit empty array for the key (the included Vue component does this automatically).

**MIME validation:** The `accept` list is validated server-side using PHP's `finfo` (content-based detection), not the browser-reported MIME type or file extension. The Vue component also filters on the client side for UX, but that filtering can be spoofed and is not the security boundary.

**Extra parameters:**

| Parameter | Type | Default | Description |
|---|---|---|---|
| `accept` | `?array` | `null` | Allowed MIME types. `null` accepts any type. |
| `maxFiles` | `int` | `1` | Maximum number of files. The Vue component enforces this client-side too. |
| `maxSize` | `?int` | `null` | Maximum file size in bytes per file. `null` allows any size. |

---

## Validation

Each setting runs Laravel validation rules on every `setValue()` call and again on `save()`. Errors are collected per key and exposed via `$collection->errors` and `$collection->hasErrors()`.

```php
$collection = $service->make(...mySettings())->parseRequest($request);

if ($collection->hasErrors()) {
    return response()->json($collection->toUnsafeArray(), 422);
}

$collection->save();
return response()->json($collection->toUnsafeArray());
```

The response shape from `toUnsafeArray()` is always:

```json
{
    "settings": { "key": { ...setting fields... }, ... },
    "errors": { "key": ["error message", ...], ... },
    "saved": true
}
```

---

## Sensitive Settings

Setting `isSensitive: true` controls whether a setting is included in `toArray()` responses.

- `toArray()` — silently excludes sensitive settings. Safe to use in customer-facing responses.
- `toUnsafeArray()` — includes all settings. Use this in admin/backend responses where credentials are intentionally exposed.

```php
// Admin panel — show everything including API keys
return response()->json($collection->toUnsafeArray());

// Customer-facing — only non-sensitive settings are included
return response()->json($collection->toArray());
```

This lets you define a mixed collection once (e.g. a payment processor with both credentials and an `is_enabled` toggle) and control what each endpoint sees purely at the serialisation call, without manually filtering arrays.

---

## Non-Editable Settings

Setting `editable: false` means the value can be read and displayed but not changed via a request. Calling `setValue()` on a non-editable setting throws `InvalidSettingState`. The Vue component also disables the input.

Use this to display read-only information in a settings panel (e.g. a plan name derived from elsewhere, or a computed value) without making it submittable.

---

## Frontend / Vue Components

### Drop-in component

The quickest integration. The `<Settings>` component renders the full settings form with a save button:

```vue
<script setup>
import Settings from '@/js/vendor/oulaa/settings/components/Settings.vue';
</script>

<template>
    <Settings
        :initial-settings="$page.props.settings"
        endpoint="/settings"
        save-button-text="Save changes"
        @saved="onSaved"
        @error="onError"
    />
</template>
```

Props:

| Prop | Type | Default | Description |
|---|---|---|---|
| `initialSettings` | `Object` | required | The `settings` object from `toUnsafeArray()`. |
| `endpoint` | `string` | `'/settings'` | POST endpoint to save to. |
| `saveButtonText` | `string` | `'Save'` | Label for the save button. |
| `showSaveButton` | `boolean` | `true` | Hide the built-in save button if you want to place your own. |

Events: `saved`, `error`, `update`, `beforeSave`.

Slots:
- `#actions` — Replace the save button area entirely. Receives `{ save, isLoading, isSaved }`.
- `#unknown-type` — Fallback for unrecognised setting types. Receives `{ setting }`.

The component also exposes `{ settings, errors, isLoading, isSaved, updateSetting, save }` via `defineExpose` for parent access via a template ref.

### Custom UI with `useSettings`

If you want full control over the UI, use the `useSettings` composable directly:

```js
import { useSettings } from '@/js/vendor/oulaa/settings/useSettings.js';

const { settings, errors, isLoading, isSaved, save, updateSetting } = useSettings(
    initialSettings,   // from page props
    '/settings',       // POST endpoint
);
```

Call `updateSetting(key, value)` when a field changes, then `await save()` to POST. The composable handles JSON vs. `multipart/form-data` automatically — if any setting has type `file`, it uses form data.

`save()` returns `{ success: boolean, settings?, errors?, error?, message? }`.

### Global component registration

Register all components globally in your `app.js` instead of importing them individually:

```js
import { registerComponents } from '@/js/vendor/oulaa/settings/components.js';

const app = createApp(App);
registerComponents(app);  // registers oulaa-boolean, oulaa-text, etc.
app.mount('#app');
```

### Passing settings from the controller

With Inertia:

```php
return inertia('Settings')->with(
    $service->make(...mySettings())->toUnsafeArray()
);
```

This merges `settings`, `errors`, and `saved` into the page props. In the component:

```vue
<Settings :initial-settings="$page.props.settings" />
```

---

## Custom Model

By default the package uses its own `Oulaa\Settings\Models\Setting` model. To use your own:

```php
// config/oulaa.php
return [
    'setting_model' => App\Models\Setting::class,
];
```

Requirements for the custom model:
- Must extend `Illuminate\Database\Eloquent\Model`
- Must be `fillable` for `key`, `value`, and `type`
- The `settings` table (or equivalent) must have `key` (unique string), `value` (JSON/text), and `type` (string) columns

If your model casts `value` to `array`/`json`, the repository detects this and skips its own JSON decode — you do not need to do anything special.

---

## Long-Running Processes

The `SettingRepository` is a singleton. It loads all settings from the database once per request lifecycle and caches them in memory. In normal PHP-FPM applications this cache is discarded naturally at the end of each request.

In **Octane** or **queue workers** the process persists across multiple requests, so you must flush the cache manually to avoid serving stale values:

```php
// In an Octane request lifecycle hook:
$service->flush();

// Or directly on the repository:
app(SettingRepository::class)->flush();
```

`SettingCollection::save()` calls `flush()` automatically, so reads after a save within the same request will always see the fresh values.

---

## Exceptions

| Exception | When |
|---|---|
| `InvalidSettingState` | A value fails validation, or a non-editable setting is modified. |
| `SettingConfigurationException` | The stored `type` for a key doesn't match the PHP class being saved — indicates a code/data mismatch (e.g. a type was renamed between deploys). |
| `RuntimeException` | Files submitted to a `File` setting without an `onUpload` handler, or the handler returned a non-`StoredFile`. |
| `InvalidArgumentException` | Duplicate setting keys in a collection, or duplicate option values in an `Enum`. |
