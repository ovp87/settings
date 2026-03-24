<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Image;
use Oulaa\Settings\StoredFile;

test('can be instantiated with required parameters', function () {
    $image = new Image(
        key: 'site_logo',
        title: 'Site Logo',
        description: 'The main logo',
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($image)->toBeInstanceOf(Image::class)
        ->and($image->key)->toBe('site_logo')
        ->and($image->title)->toBe('Site Logo')
        ->and($image->type)->toBe('image');
});

test('maxFiles is always 1', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($image->maxFiles)->toBe(1);
});

test('defaults accept to common image MIME types', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($image->accept)->toContain('image/jpeg')
        ->and($image->accept)->toContain('image/png')
        ->and($image->accept)->toContain('image/webp')
        ->and($image->accept)->toContain('image/gif')
        ->and($image->accept)->toContain('image/svg+xml')
        ->and($image->accept)->toContain('image/avif');
});

test('allows custom accept to override defaults', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        accept: ['image/png'],
    );

    expect($image->accept)->toBe(['image/png']);
});

test('stores dimension constraints', function () {
    $image = new Image(
        key: 'banner',
        title: 'Banner',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        minWidth: 800,
        maxWidth: 1920,
        minHeight: 200,
        maxHeight: 600,
        aspectRatio: 16 / 9,
    );

    expect($image->minWidth)->toBe(800)
        ->and($image->maxWidth)->toBe(1920)
        ->and($image->minHeight)->toBe(200)
        ->and($image->maxHeight)->toBe(600)
        ->and($image->aspectRatio)->toEqualWithDelta(16 / 9, 0.0001);
});

test('validates minimum width on upload', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        minWidth: 200,
    );
    $image->onUpload(fn($file, $key) => new StoredFile('uploads/img.jpg', 'img.jpg', 'image/jpeg', 1024));

    // Create a 50x50 image
    $upload = UploadedFile::fake()->image('small.jpg', 50, 50);
    $image->setValue([$upload]);

    expect($image->validState)->toBeFalse()
        ->and($image->errors)->toContain('Image width 50px is below the minimum of 200px.');
});

test('validates maximum width on upload', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxWidth: 100,
    );
    $image->onUpload(fn($file, $key) => new StoredFile('uploads/img.jpg', 'img.jpg', 'image/jpeg', 1024));

    $upload = UploadedFile::fake()->image('wide.jpg', 500, 50);
    $image->setValue([$upload]);

    expect($image->validState)->toBeFalse()
        ->and($image->errors)->toContain('Image width 500px exceeds the maximum of 100px.');
});

test('validates minimum height on upload', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        minHeight: 200,
    );
    $image->onUpload(fn($file, $key) => new StoredFile('uploads/img.jpg', 'img.jpg', 'image/jpeg', 1024));

    $upload = UploadedFile::fake()->image('short.jpg', 300, 50);
    $image->setValue([$upload]);

    expect($image->validState)->toBeFalse()
        ->and($image->errors)->toContain('Image height 50px is below the minimum of 200px.');
});

test('validates maximum height on upload', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxHeight: 100,
    );
    $image->onUpload(fn($file, $key) => new StoredFile('uploads/img.jpg', 'img.jpg', 'image/jpeg', 1024));

    $upload = UploadedFile::fake()->image('tall.jpg', 50, 500);
    $image->setValue([$upload]);

    expect($image->validState)->toBeFalse()
        ->and($image->errors)->toContain('Image height 500px exceeds the maximum of 100px.');
});

test('validates aspect ratio within tolerance', function () {
    $image = new Image(
        key: 'banner',
        title: 'Banner',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        aspectRatio: 16 / 9,
    );
    $image->onUpload(fn($file, $key) => new StoredFile('uploads/img.jpg', 'img.jpg', 'image/jpeg', 1024));

    // 100x100 is 1:1, not 16:9
    $upload = UploadedFile::fake()->image('square.jpg', 100, 100);
    $image->setValue([$upload]);

    expect($image->validState)->toBeFalse()
        ->and(implode(' ', $image->errors))->toContain('aspect ratio');
});

test('accepts image within aspect ratio tolerance', function () {
    $image = new Image(
        key: 'banner',
        title: 'Banner',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        aspectRatio: 16 / 9,
    );
    $image->onUpload(fn($file, $key) => new StoredFile('uploads/img.jpg', 'img.jpg', 'image/jpeg', 1024));

    // 1600x900 is exactly 16:9
    $upload = UploadedFile::fake()->image('banner.jpg', 1600, 900);
    $image->setValue([$upload]);

    expect($image->validState)->toBeTrue()
        ->and($image->errors)->toBeEmpty();
});

test('passes validation when dimensions are within all constraints', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        minWidth: 100,
        maxWidth: 500,
        minHeight: 100,
        maxHeight: 500,
    );
    $image->onUpload(fn($file, $key) => new StoredFile('uploads/img.jpg', 'img.jpg', 'image/jpeg', 1024));

    $upload = UploadedFile::fake()->image('good.jpg', 300, 300);
    $image->setValue([$upload]);

    expect($image->validState)->toBeTrue()
        ->and($image->errors)->toBeEmpty();
});

test('can save and reload value', function () {
    $stored = new StoredFile('uploads/logo.png', 'logo.png', 'image/png', 2048);

    $image = new Image(
        key: 'save_reload_image',
        title: 'Logo',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );
    $image->onUpload(fn($file, $key) => $stored);

    $upload = UploadedFile::fake()->image('logo.png', 200, 200);
    $image->setValue([$upload]);
    $image->save();

    // Reload
    $reloaded = new Image(
        key: 'save_reload_image',
        title: 'Logo',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($reloaded->value)->toHaveCount(1)
        ->and($reloaded->value[0]->path)->toBe('uploads/logo.png');
});

test('toArray returns correct structure', function () {
    $image = new Image(
        key: 'banner',
        title: 'Banner',
        description: 'Site banner',
        defaultValue: null,
        editable: true,
        isSensitive: false,
        minWidth: 800,
        maxWidth: 1920,
        minHeight: 200,
        maxHeight: 600,
        aspectRatio: 16 / 9,
        maxSize: 5 * 1024 * 1024,
    );

    $array = $image->toArray();

    expect($array)->toHaveKeys([
        'key', 'title', 'description', 'value', 'type',
        'is_editable', 'is_sensitive', 'errors', 'is_valid',
        'min_width', 'max_width', 'min_height', 'max_height',
        'aspect_ratio', 'max_size', 'accept', 'max_files',
    ])
        ->and($array['type'])->toBe('image')
        ->and($array['min_width'])->toBe(800)
        ->and($array['max_width'])->toBe(1920)
        ->and($array['min_height'])->toBe(200)
        ->and($array['max_height'])->toBe(600)
        ->and($array['aspect_ratio'])->toEqualWithDelta(16 / 9, 0.0001)
        ->and($array['max_size'])->toBe(5 * 1024 * 1024)
        ->and($array['max_files'])->toBe(1);
});

test('toArray redacts value and type-specific keys when sensitive', function () {
    $image = new Image(
        key: 'secret_image',
        title: 'Secret Image',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: true,
        minWidth: 100,
        aspectRatio: 1.0,
    );

    $array = $image->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array)->not->toHaveKey('min_width')
        ->and($array)->not->toHaveKey('aspect_ratio')
        ->and($array)->not->toHaveKey('accept');
});

test('toUnsafeArray returns all data for sensitive setting', function () {
    $image = new Image(
        key: 'secret_image',
        title: 'Secret Image',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: true,
        minWidth: 100,
    );

    $array = $image->toUnsafeArray();

    expect($array)->toHaveKey('min_width')
        ->and($array['min_width'])->toBe(100)
        ->and($array['is_sensitive'])->toBeTrue();
});

test('cannot modify a non-editable setting', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: false,
        isSensitive: false,
    );

    $upload = UploadedFile::fake()->image('photo.jpg');

    expect(fn() => $image->setValue([$upload]))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('dimension constraints default to null', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($image->minWidth)->toBeNull()
        ->and($image->maxWidth)->toBeNull()
        ->and($image->minHeight)->toBeNull()
        ->and($image->maxHeight)->toBeNull()
        ->and($image->aspectRatio)->toBeNull();
});

test('rejects non-image MIME types with default accept', function () {
    $image = new Image(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );
    $image->onUpload(fn($file, $key) => new StoredFile('uploads/doc.pdf', 'doc.pdf', 'application/pdf', 1024));

    $upload = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
    $image->setValue([$upload]);

    expect($image->validState)->toBeFalse()
        ->and(implode(' ', $image->errors))->toContain('not allowed');
});
