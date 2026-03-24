<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Repositories\SettingRepository;

/** @extends Setting<?array<StoredFile>> */
class File extends Setting
{
    /** @var StoredFile[]|null */
    public ?array $value = null;

    /** @var UploadedFile[] */
    protected array $pendingUploads = [];

    /** @var StoredFile[] */
    protected array $filesToDelete = [];

    protected ?Closure $uploadHandler = null;
    protected ?Closure $deleteHandler = null;
    protected ?Closure $urlHandler = null;

    public function __construct(
        public readonly string $key,
        public string $title,
        public ?string $description,
        public ?array $defaultValue,
        public readonly bool $editable,
        public readonly bool $isSensitive,
        /** Allowed MIME types (strings or MimeType enums). Validated server-side via content detection, not extension. */
        public ?array $accept = null,
        public int $maxFiles = 1,
        /** Max file size in bytes. Null allows any size. */
        public ?int $maxSize = null,
        /**
         * Laravel validation rules for the setting as a whole (e.g. 'required').
         * Per-file MIME and size constraints are handled by $accept/$maxSize, not here.
         */
        public array $rules = [],
    ) {
        $this->accept = $this->resolveAccept($this->accept);
        $this->type = 'file';
        $this->loadValue();
        parent::__construct();
    }

    /** Override required: parent's loadValue() can't convert DB JSON arrays to StoredFile objects. */
    protected function loadValue(): void
    {
        $raw = app(SettingRepository::class)->getValueByKey($this->key) ?? $this->defaultValue;

        if (!is_array($raw) && !is_null($raw)) {
            $this->value = $this->defaultValue;
            return;
        }

        if (is_array($raw)) {
            $files = [];
            foreach ($raw as $item) {
                if ($item instanceof StoredFile) {
                    $files[] = $item;
                } elseif (is_array($item) && $f = StoredFile::fromArray($item)) {
                    $files[] = $f;
                }
            }
            $this->value = empty($files) ? null : $files;
        } else {
            $this->value = null;
        }
    }

    /**
     * Absence means "no change" — not "clear all files".
     * Send an explicit empty array to remove all files.
     */
    public function onAbsentFromRequest(): void {}

    /** Handler: function(UploadedFile $file, string $key): StoredFile — use Storage facade, never user-derived paths. */
    public function onUpload(Closure $handler): static
    {
        $this->uploadHandler = $handler;
        return $this;
    }

    /** Handler: function(StoredFile $file, string $key): void */
    public function onDelete(Closure $handler): static
    {
        $this->deleteHandler = $handler;
        return $this;
    }

    /**
     * Handler: function(StoredFile $file, string $key): string|array<string,string>
     * Called at serialisation time, so URLs always reflect the current APP_URL.
     * Return a string to set a single `url`. Return an associative array to set
     * a named `urls` map (e.g. ['mobile' => '...', 'desktop' => '...']).
     * Prefer this over embedding a URL in the StoredFile returned from onUpload().
     */
    public function onUrl(Closure $handler): static
    {
        $this->urlHandler = $handler;
        return $this;
    }

    public function setValue($value): static
    {
        $items = $this->normalizeToArray($value);

        $newUploads = [];
        $trusted = [];
        $unverified = [];

        foreach ($items as $item) {
            if ($item instanceof UploadedFile) {
                $newUploads[] = $item;
            } elseif ($item instanceof StoredFile) {
                $trusted[] = $item;
            } elseif (is_array($item) && $f = StoredFile::fromArray($item)) {
                $unverified[] = $f;
            }
        }

        // Array-derived references come from HTTP input and may contain arbitrary paths.
        // verifyAgainstStoredValue() accepts only paths already stored for this setting.
        $newExisting = array_merge($trusted, $this->verifyAgainstStoredValue($unverified));

        $existingPaths = array_map(fn(StoredFile $f) => $f->path, $this->value ?? []);
        $newPaths      = array_map(fn(StoredFile $f) => $f->path, $newExisting);
        sort($existingPaths);
        sort($newPaths);

        if (empty($newUploads) && $existingPaths === $newPaths) {
            return $this;
        }

        if (!$this->editable) {
            throw new InvalidSettingState("Cannot modify non-editable setting: {$this->key}");
        }

        if (!empty($newUploads) && !$this->uploadHandler) {
            throw new InvalidSettingState("File setting '{$this->key}': call onUpload() before submitting files.");
        }

        // Track files that are being removed
        $keepPaths = array_map(fn(StoredFile $f) => $f->path, $newExisting);
        $this->filesToDelete = array_values(array_filter(
            $this->value ?? [],
            fn(StoredFile $f) => !in_array($f->path, $keepPaths, true),
        ));

        $this->pendingUploads = $newUploads;
        $this->value = empty($newExisting) ? null : $newExisting;
        $this->validateFiles();

        return $this;
    }

    /**
     * Only paths already stored for this setting are accepted.
     * This prevents path injection and MIME spoofing from user-submitted references.
     */
    private function verifyAgainstStoredValue(array $submitted): array
    {
        $byPath = [];
        foreach ($this->value ?? [] as $f) {
            $byPath[$f->path] = $f;
        }

        $verified = [];
        foreach ($submitted as $f) {
            if (isset($byPath[$f->path])) {
                $verified[] = $byPath[$f->path]; // always the server's authoritative copy
            }
        }

        return $verified;
    }

    /** Resolve MimeType enums to their string values. */
    private function resolveAccept(?array $accept): ?array
    {
        if ($accept === null) {
            return null;
        }

        return array_map(
            fn($mime) => $mime instanceof MimeType ? $mime->value : $mime,
            $accept,
        );
    }

    private function normalizeToArray(mixed $value): array
    {
        if ($value === null) return [];
        if ($value instanceof UploadedFile || $value instanceof StoredFile) return [$value];
        if (!is_array($value)) return [];

        return array_values(array_filter(
            $value,
            fn($i) => $i instanceof UploadedFile || $i instanceof StoredFile || is_array($i),
        ));
    }

    protected function validateFiles(): void
    {
        parent::validate();
        $ruleErrors = $this->errors;

        $total = count($this->value ?? []) + count($this->pendingUploads);
        if ($total > $this->maxFiles) {
            $this->errors = array_merge($ruleErrors, ["Too many files. Max: {$this->maxFiles}"]);
            $this->validState = false;
            return;
        }

        $errors = [];

        if ($this->accept) {
            foreach ($this->value ?? [] as $file) {
                if (!in_array($file->mime, $this->accept, true)) {
                    $errors[] = "File type '" . StoredFile::mimeLabel($file->mime) . "' not allowed.";
                }
            }

            foreach ($this->pendingUploads as $upload) {
                $mime = $upload->getMimeType();
                if (!in_array($mime, $this->accept, true)) {
                    $errors[] = "File type '" . StoredFile::mimeLabel($mime) . "' not allowed.";
                }
            }
        }

        foreach ($this->pendingUploads as $upload) {
            if ($this->maxSize !== null && $upload->getSize() > $this->maxSize) {
                $mb = fn(int $b) => round($b / (1024 * 1024), 2);
                $errors[] = "'{$upload->getClientOriginalName()}' is too large ({$mb($upload->getSize())}MB). Max: {$mb($this->maxSize)}MB.";
            }
        }

        $this->errors     = array_merge($ruleErrors, $errors);
        $this->validState = empty($this->errors);
    }

    /**
     * Operation order:
     * 1. Upload  — fails fast before the DB is touched.
     * 2. Persist — writes the new state.
     * 3. Delete  — deferred via afterCommit() so a rollback cannot leave the DB
     *              referencing files that have already been deleted from disk.
     * @throws InvalidSettingState
     */
    public function save(): static
    {
        if (!$this->editable) {
            throw new InvalidSettingState("Setting {$this->key} is not editable");
        }

        if (!$this->validState) {
            throw new InvalidSettingState(implode(', ', $this->errors) ?: "Invalid state: {$this->key}");
        }

        foreach ($this->pendingUploads as $upload) {
            $stored = ($this->uploadHandler)($upload, $this->key);
            if (!$stored instanceof StoredFile) {
                throw new InvalidSettingState("onUpload handler for '{$this->key}' must return a StoredFile.");
            }
            $this->value = array_merge($this->value ?? [], [$stored]);
        }
        $this->pendingUploads = [];

        $this->validateFiles();
        if (!$this->validState) {
            throw new InvalidSettingState(implode(', ', $this->errors) ?: "Invalid state after upload: {$this->key}");
        }

        $this->persist();

        $filesToDelete    = $this->filesToDelete;
        $this->filesToDelete = [];

        if (!empty($filesToDelete)) {
            if ($this->deleteHandler) {
                $handler = $this->deleteHandler;
                $key     = $this->key;
                DB::afterCommit(function () use ($handler, $filesToDelete, $key) {
                    foreach ($filesToDelete as $file) {
                        try {
                            $handler($file, $key);
                        } catch (\Throwable $e) {
                            Log::error("Failed to delete file for setting '{$key}': {$e->getMessage()}", [
                                'path' => $file->path,
                            ]);
                        }
                    }
                });
            } else {
                Log::warning("File setting '{$this->key}': files dereferenced but no deleteHandler registered.", [
                    'paths' => array_map(fn(StoredFile $f) => $f->path, $filesToDelete),
                ]);
            }
        }

        return $this;
    }

    protected function persist(): void
    {
        $serialized = $this->value
            ? array_map(fn(StoredFile $f) => $f->toArray(), $this->value)
            : null;

        app(SettingRepository::class)->updateOrCreate($this->key, $serialized, $this->type);
    }

    protected function serializeValue(): mixed
    {
        if (!$this->value) {
            return null;
        }

        return array_map(function (StoredFile $f) {
            $data = $f->toArray();
            if ($this->urlHandler) {
                $result = ($this->urlHandler)($f, $this->key);
                if (is_array($result)) {
                    $data['urls'] = $result;
                } else {
                    $data['url'] = $result;
                }
            }
            return $data;
        }, $this->value);
    }

    protected function serializeDefaultValue(): mixed
    {
        return $this->defaultValue
            ? array_map(fn(StoredFile $f) => $f->toArray(), $this->defaultValue)
            : null;
    }

    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'max_files' => $this->maxFiles,
            'max_size' => $this->maxSize,
            'accept' => $this->accept,
        ]);
    }
}
