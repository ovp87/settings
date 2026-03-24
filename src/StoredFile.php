<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Represents a server-side reference to an already-stored file.
 * Always construct from a server-generated path (e.g. from UploadedFile::store()).
 * Never use a path sourced from user input — File::setValue() enforces this via
 * verifyAgainstStoredValue(), but the responsibility starts in your onUpload() handler.
 */
final readonly class StoredFile implements Arrayable
{
    public function __construct(
        public string $path,
        public string $originalName,
        public string $mime,
        public int $size,
        public ?string $url = null,
        /** Arbitrary key/value data for use in onDelete/onUrl handlers. Not interpreted by the package. */
        public array $meta = [],
    ) {
    }

    /**
     * Reconstruct from a stored array. Returns null for malformed input.
     * Path verification is NOT done here — the security boundary is
     * File::verifyAgainstStoredValue(), which only accepts paths already stored
     * for the setting being updated.
     */
    public static function fromArray(array $data): ?self
    {
        if (!isset($data['path'], $data['original_name'], $data['mime'], $data['size'])) {
            return null;
        }

        return new self(
            path: $data['path'],
            originalName: $data['original_name'],
            mime: $data['mime'],
            size: (int) $data['size'],
            url: $data['url'] ?? null,
            meta: $data['meta'] ?? [],
        );
    }

    /** Human-readable label for a MIME type (e.g. "image/jpeg" → "JPEG"). */
    public static function mimeLabel(string $mime): string
    {
        return match ($mime) {
            'image/jpeg', 'image/jpg' => 'JPEG',
            'image/png'               => 'PNG',
            'image/gif'               => 'GIF',
            'image/webp'              => 'WebP',
            'image/svg+xml'           => 'SVG',
            'image/avif'              => 'AVIF',
            'image/tiff'              => 'TIFF',
            'image/bmp'               => 'BMP',
            'application/pdf'         => 'PDF',
            'application/zip'         => 'ZIP',
            'application/json'        => 'JSON',
            'text/plain'              => 'Plain text',
            'text/csv'                => 'CSV',
            'text/html'               => 'HTML',
            'video/mp4'               => 'MP4',
            'video/webm'              => 'WebM',
            'audio/mpeg'              => 'MP3',
            'audio/wav'               => 'WAV',
            default                   => ltrim(strstr($mime, '/'), '/'),
        };
    }

    public function toArray(): array
    {
        $data = [
            'path'          => $this->path,
            'original_name' => $this->originalName,
            'mime'          => $this->mime,
            'size'          => $this->size,
        ];

        if ($this->url !== null) {
            $data['url'] = $this->url;
        }

        if (!empty($this->meta)) {
            $data['meta'] = $this->meta;
        }

        return $data;
    }
}
