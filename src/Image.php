<?php

declare(strict_types=1);

namespace Oulaa\Settings;

use Illuminate\Http\UploadedFile;

/**
 * Single-image setting with optional dimension constraints and aspect-ratio
 * locking for client-side cropping.
 *
 * Extends File with maxFiles fixed to 1 and accept defaulting to common
 * image MIME types. Adds width/height/aspect-ratio validation on uploads.
 *
 * @extends File
 */
class Image extends File
{
    public const DEFAULT_ACCEPT = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/svg+xml',
        'image/avif',
    ];

    public ?int $minWidth;
    public ?int $maxWidth;
    public ?int $minHeight;
    public ?int $maxHeight;

    /**
     * Desired aspect ratio as width/height (e.g. 16/9, 1.0 for square).
     * Enforced client-side by the crop tool; validated server-side with
     * a small tolerance to account for rounding.
     */
    public ?float $aspectRatio;

    public function __construct(
        string $key,
        string $title,
        ?string $description,
        ?array $defaultValue,
        bool $editable,
        bool $isSensitive,
        ?int $minWidth = null,
        ?int $maxWidth = null,
        ?int $minHeight = null,
        ?int $maxHeight = null,
        ?float $aspectRatio = null,
        /** Allowed image MIME types. Defaults to common web image formats. */
        ?array $accept = null,
        /** Max file size in bytes. Null allows any size. */
        ?int $maxSize = null,
        array $rules = [],
    ) {
        $this->minWidth = $minWidth;
        $this->maxWidth = $maxWidth;
        $this->minHeight = $minHeight;
        $this->maxHeight = $maxHeight;
        $this->aspectRatio = $aspectRatio;

        parent::__construct(
            key: $key,
            title: $title,
            description: $description,
            defaultValue: $defaultValue,
            editable: $editable,
            isSensitive: $isSensitive,
            accept: $accept ?? self::DEFAULT_ACCEPT,
            maxFiles: 1,
            maxSize: $maxSize,
            rules: $rules,
        );

        $this->type = 'image';
    }

    protected function validateFiles(): void
    {
        parent::validateFiles();

        if (!$this->validState) {
            return;
        }

        $errors = [];

        foreach ($this->pendingUploads as $upload) {
            $errors = array_merge($errors, $this->validateDimensions($upload));
        }

        if (!empty($errors)) {
            $this->errors = array_merge($this->errors, $errors);
            $this->validState = false;
        }
    }

    /**
     * @return string[] Validation error messages (empty if valid).
     */
    private function validateDimensions(UploadedFile $upload): array
    {
        $path = $upload->getRealPath();
        if (!$path) {
            return [];
        }

        $info = @getimagesize($path);
        if ($info === false) {
            return ["'{$upload->getClientOriginalName()}' is not a valid image."];
        }

        [$width, $height] = $info;
        $errors = [];

        if ($this->minWidth !== null && $width < $this->minWidth) {
            $errors[] = "Image width {$width}px is below the minimum of {$this->minWidth}px.";
        }

        if ($this->maxWidth !== null && $width > $this->maxWidth) {
            $errors[] = "Image width {$width}px exceeds the maximum of {$this->maxWidth}px.";
        }

        if ($this->minHeight !== null && $height < $this->minHeight) {
            $errors[] = "Image height {$height}px is below the minimum of {$this->minHeight}px.";
        }

        if ($this->maxHeight !== null && $height > $this->maxHeight) {
            $errors[] = "Image height {$height}px exceeds the maximum of {$this->maxHeight}px.";
        }

        if ($this->aspectRatio !== null && $height > 0) {
            $actual = $width / $height;
            // Allow 1% tolerance for rounding from the crop tool.
            if (abs($actual - $this->aspectRatio) / $this->aspectRatio > 0.01) {
                $expected = round($this->aspectRatio, 4);
                $got = round($actual, 4);
                $errors[] = "Image aspect ratio {$got} does not match the required {$expected}.";
            }
        }

        return $errors;
    }

    public function toUnsafeArray(): array
    {
        return array_merge($this->baseArray(), [
            'max_files'    => $this->maxFiles,
            'max_size'     => $this->maxSize,
            'accept'       => $this->accept,
            'min_width'    => $this->minWidth,
            'max_width'    => $this->maxWidth,
            'min_height'   => $this->minHeight,
            'max_height'   => $this->maxHeight,
            'aspect_ratio' => $this->aspectRatio,
        ]);
    }
}
