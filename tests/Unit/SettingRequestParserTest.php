<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Oulaa\Settings\SettingRequestParser;

// ─── parseJson path (no 'settings' key) ───────────────────────────────────────

test('plain JSON request returns all fields as-is', function () {
    $request = Request::create('/settings', 'POST', [
        'name' => 'Jane',
        'enabled' => true,
    ]);

    $result = (new SettingRequestParser($request))->parse();

    expect($result)->toBe(['name' => 'Jane', 'enabled' => true]);
});

test('plain JSON request strips the settings key if present as a non-JSON string', function () {
    $request = Request::create('/settings', 'POST', [
        'name' => 'Jane',
        'settings' => 'should be stripped',
    ]);

    $result = (new SettingRequestParser($request))->parse();

    expect($result)->toBe(['name' => 'Jane'])
        ->and($result)->not->toHaveKey('settings');
});

test('empty plain request returns empty array', function () {
    $request = Request::create('/settings', 'POST', []);

    $result = (new SettingRequestParser($request))->parse();

    expect($result)->toBe([]);
});

// ─── parseFormData path ('settings' key present) ──────────────────────────────

test('FormData with settings JSON string decodes to key-value array', function () {
    $request = Request::create('/settings', 'POST', [
        'settings' => json_encode(['bio' => 'Hello', 'active' => true]),
    ]);

    $result = (new SettingRequestParser($request))->parse();

    expect($result)->toBe(['bio' => 'Hello', 'active' => true]);
});

test('FormData with settings already decoded as array passes through', function () {
    // Some middleware may decode JSON body so 'settings' arrives as an array
    $request = Request::create('/settings', 'POST', [
        'settings' => ['bio' => 'Hello', 'active' => true],
    ]);

    $result = (new SettingRequestParser($request))->parse();

    expect($result)->toBe(['bio' => 'Hello', 'active' => true]);
});

test('FormData merges file uploads with matching key from settings JSON', function () {
    $settingsJson = json_encode([
        'avatar' => [
            ['path' => 'uploads/existing.jpg', 'original_name' => 'existing.jpg', 'mime' => 'image/jpeg', 'size' => 1024],
        ],
    ]);

    $request = Request::create('/settings', 'POST', ['settings' => $settingsJson]);
    $newUpload = UploadedFile::fake()->image('new.jpg');
    // Files arrive as arrays from multipart form submissions
    $request->files->set('avatar', [$newUpload]);

    $result = (new SettingRequestParser($request))->parse();

    expect($result['avatar'])->toHaveCount(2)
        ->and($result['avatar'][0])->toBeArray() // existing metadata
        ->and($result['avatar'][1])->toBeInstanceOf(UploadedFile::class); // new upload
});

test('FormData file upload with no matching settings entry creates key', function () {
    $request = Request::create('/settings', 'POST', ['settings' => '{}']);
    $upload = UploadedFile::fake()->image('photo.jpg');
    $request->files->set('avatar', [$upload]);

    $result = (new SettingRequestParser($request))->parse();

    expect($result)->toHaveKey('avatar')
        ->and($result['avatar'][0])->toBeInstanceOf(UploadedFile::class);
});

test('FormData with multiple file keys merges each independently', function () {
    $request = Request::create('/settings', 'POST', ['settings' => '{}']);
    $request->files->set('photo', [UploadedFile::fake()->image('a.jpg')]);
    $request->files->set('document', [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')]);

    $result = (new SettingRequestParser($request))->parse();

    expect($result)->toHaveKey('photo')
        ->and($result)->toHaveKey('document')
        ->and($result['photo'][0])->toBeInstanceOf(UploadedFile::class)
        ->and($result['document'][0])->toBeInstanceOf(UploadedFile::class);
});

test('FormData with empty settings JSON and no files returns empty array', function () {
    $request = Request::create('/settings', 'POST', ['settings' => '{}']);

    $result = (new SettingRequestParser($request))->parse();

    expect($result)->toBe([]);
});
