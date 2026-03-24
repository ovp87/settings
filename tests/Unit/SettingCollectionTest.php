<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Oulaa\Settings\Boolean;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\File;
use Oulaa\Settings\StoredFile;
use Oulaa\Settings\Text;
use Oulaa\Settings\SettingCollection;

beforeEach(function () {
    Storage::fake('test-disk');
});

test('form submission with non-editable settings works when value unchanged', function () {
    // Simulate a form with editable and non-editable settings
    $collection = new SettingCollection(
        new Boolean(
            key: 'user_enabled',
            title: 'User Enabled',
            description: null,
            defaultValue: true,
            editable: true,
            isSensitive: false
        ),
        new Text(
            key: 'app_name',
            title: 'Application Name',
            description: null,
            defaultValue: 'MyApp',
            editable: false, // ❌ Not editable
            isSensitive: false
        )
    );

    // Simulate form submission where both values are sent (unchanged app_name)
    $formData = [
        'user_enabled' => false, // Changed
        'app_name' => 'MyApp', // Unchanged - should not throw
    ];

    // This should not throw an exception
    $collection->setValues($formData);

    expect($collection->settings['user_enabled']->value)->toBeFalse()
        ->and($collection->settings['app_name']->value)->toBe('MyApp');
});

test('form submission with non-editable settings fails when value changed', function () {
    $collection = new SettingCollection(
        new Text(
            key: 'app_name',
            title: 'Application Name',
            description: null,
            defaultValue: 'MyApp',
            editable: false,
            isSensitive: false
        )
    );

    // Try to change the non-editable setting
    $formData = [
        'app_name' => 'DifferentApp', // ❌ Attempting to change
    ];

    $collection->setValues($formData);

    expect($collection->settings['app_name']->validState)->toBeFalse()
        ->and($collection->errors['app_name'])->toContain('Cannot modify non-editable setting: app_name');
});

test('file setting missing from request keeps existing files (no-op)', function () {
    $existingFile = new StoredFile('uploads/existing.jpg', 'existing.jpg', 'image/jpeg', 1024);

    $fileDeleteCalled = false;

    $fileSetting = new File(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: [$existingFile],
        editable: true,
        isSensitive: false
    );

    $fileSetting->onDelete(function (StoredFile $fileValue, string $key) use (&$fileDeleteCalled) {
        $fileDeleteCalled = true;
    });

    $textSetting = new Text(
        key: 'name',
        title: 'Name',
        description: null,
        defaultValue: 'John',
        editable: true,
        isSensitive: false
    );

    $collection = new SettingCollection($fileSetting, $textSetting);

    // Avatar key is absent — should keep existing files, not delete them.
    // To delete files, the request must explicitly send null or [].
    $collection->setValues([
        'name' => 'Jane',
    ]);

    $collection->save();

    expect($fileDeleteCalled)->toBeFalse()
        ->and($fileSetting->value)->toEqual([$existingFile]) // files preserved
        ->and($textSetting->value)->toBe('Jane');
});

test('non-file settings missing from request keep their existing values', function () {
    $textSetting = new Text(
        key: 'name',
        title: 'Name',
        description: null,
        defaultValue: 'John',
        editable: true,
        isSensitive: false
    );

    $collection = new SettingCollection($textSetting);

    // Request doesn't include 'name' - should keep existing value
    $collection->setValues([]);

    expect($textSetting->value)->toBe('John'); // Unchanged
});

test('file setting with empty array in request deletes all files', function () {
    $existingFile = new StoredFile('uploads/file.jpg', 'file.jpg', 'image/jpeg', 1024);

    $fileDeleteCalled = false;

    $fileSetting = new File(
        key: 'documents',
        title: 'Documents',
        description: null,
        defaultValue: [$existingFile],
        editable: true,
        isSensitive: false
    );

    $fileSetting->onDelete(function (StoredFile $fileValue, string $key) use (&$fileDeleteCalled) {
        $fileDeleteCalled = true;
    });

    $collection = new SettingCollection($fileSetting);

    // Explicitly send empty array
    $collection->setValues([
        'documents' => []
    ]);

    $collection->save();

    expect($fileDeleteCalled)->toBeTrue()
        ->and($fileSetting->value)->toBeNull();
});

test('file setting with null in request deletes all files', function () {
    $existingFile = new StoredFile('uploads/file.jpg', 'file.jpg', 'image/jpeg', 1024);

    $fileDeleteCalled = false;

    $fileSetting = new File(
        key: 'photos',
        title: 'Photos',
        description: null,
        defaultValue: [$existingFile],
        editable: true,
        isSensitive: false
    );

    $fileSetting->onDelete(function (StoredFile $fileValue, string $key) use (&$fileDeleteCalled) {
        $fileDeleteCalled = true;
    });

    $collection = new SettingCollection($fileSetting);

    // Explicitly send null
    $collection->setValues([
        'photos' => null
    ]);

    $collection->save();

    expect($fileDeleteCalled)->toBeTrue()
        ->and($fileSetting->value)->toBeNull();
});

test('mixed collection handles explicit file deletions and other setting updates', function () {
    $existingFile1 = new StoredFile('uploads/file1.jpg', 'file1.jpg', 'image/jpeg', 1024);
    $existingFile2 = new StoredFile('uploads/file2.jpg', 'file2.jpg', 'image/jpeg', 2048);

    $deletedFiles = [];

    $fileSetting1 = new File(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: [$existingFile1],
        editable: true,
        isSensitive: false
    )->onDelete(function (StoredFile $fileValue) use (&$deletedFiles) {
        $deletedFiles[] = $fileValue->path;
    });

    $fileSetting2 = new File(
        key: 'banner',
        title: 'Banner',
        description: null,
        defaultValue: [$existingFile2],
        editable: true,
        isSensitive: false,
        maxFiles: 2
    )->onDelete(function (StoredFile $fileValue) use (&$deletedFiles) {
        $deletedFiles[] = $fileValue->path;
    });

    $textSetting = new Text(
        key: 'bio',
        title: 'Bio',
        description: null,
        defaultValue: 'Old bio',
        editable: true,
        isSensitive: false
    );

    $collection = new SettingCollection($fileSetting1, $fileSetting2, $textSetting);

    // avatar: explicitly null (delete all files)
    // banner: keep existing file
    // bio: update value
    $collection->setValues([
        'avatar' => null,            // explicit delete signal
        'banner' => [$existingFile2], // keep this file
        'bio' => 'New bio',
    ]);

    $collection->save();

    expect($deletedFiles)->toHaveCount(1)
        ->and($deletedFiles)->toContain('uploads/file1.jpg')
        ->and($fileSetting1->value)->toBeNull()
        ->and($fileSetting2->value)->toHaveCount(1)
        ->and($textSetting->value)->toBe('New bio');
});

// parseRequest() tests

test('parseRequest handles JSON-only request', function () {
    $textSetting = new Text(
        key: 'name',
        title: 'Name',
        description: null,
        defaultValue: 'John',
        editable: true,
        isSensitive: false
    );

    $boolSetting = new Boolean(
        key: 'enabled',
        title: 'Enabled',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false
    );

    $collection = new SettingCollection($textSetting, $boolSetting);

    $request = Request::create('/settings', 'POST', [
        'name' => 'Jane',
        'enabled' => true
    ]);

    $result = $collection->parseRequest($request);

    expect($result)->toBe($collection)
        ->and($textSetting->value)->toBe('Jane')
        ->and($boolSetting->value)->toBeTrue();
});

test('parseRequest handles FormData with settings JSON field', function () {
    $textSetting = new Text(
        key: 'bio',
        title: 'Bio',
        description: null,
        defaultValue: 'Old bio',
        editable: true,
        isSensitive: false
    );

    $collection = new SettingCollection($textSetting);

    // Simulate FormData with 'settings' JSON field
    $request = Request::create('/settings', 'POST', [
        'settings' => json_encode(['bio' => 'New bio'])
    ]);

    $result = $collection->parseRequest($request);

    expect($result)->toBe($collection)
        ->and($textSetting->value)->toBe('New bio');
});

test('parseRequest handles FormData with file uploads', function () {
    $fileSetting = new File(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $collection = new SettingCollection($fileSetting);

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');

    // Simulate FormData with file upload
    $request = Request::create('/settings', 'POST', ['settings' => '{}']);
    $request->files->set('avatar', $uploadedFile);

    $result = $collection->parseRequest($request);

    expect($result)->toBe($collection);
    // File should be in pending uploads, value still null until save
    expect($fileSetting->value)->toBeNull();
});

test('parseRequest merges existing file metadata with new uploads', function () {
    $existingFile = new StoredFile('uploads/existing.jpg', 'existing.jpg', 'image/jpeg', 1024);

    $fileSetting = new File(
        key: 'photos',
        title: 'Photos',
        description: null,
        defaultValue: [$existingFile],
        editable: true,
        isSensitive: false,
        maxFiles: 3
    );

    $collection = new SettingCollection($fileSetting);

    $newUpload = UploadedFile::fake()->image('new.jpg');

    // Simulate FormData with existing file metadata in JSON AND new upload
    $settingsJson = json_encode([
        'photos' => [
            ['path' => 'uploads/existing.jpg', 'original_name' => 'existing.jpg', 'mime' => 'image/jpeg', 'size' => 1024]
        ]
    ]);

    $request = Request::create('/settings', 'POST', ['settings' => $settingsJson]);
    $request->files->set('photos', $newUpload);

    $result = $collection->parseRequest($request);

    expect($result)->toBe($collection)
        ->and($fileSetting->value)->toHaveCount(1) // Existing file
        ->and($fileSetting->value[0]->path)->toBe('uploads/existing.jpg');
});

test('parseRequest handles request with no settings key', function () {
    $textSetting = new Text(
        key: 'title',
        title: 'Title',
        description: null,
        defaultValue: 'Default',
        editable: true,
        isSensitive: false
    );

    $collection = new SettingCollection($textSetting);

    // Regular request without 'settings' key
    $request = Request::create('/settings', 'POST', [
        'title' => 'Updated Title'
    ]);

    $result = $collection->parseRequest($request);

    expect($result)->toBe($collection)
        ->and($textSetting->value)->toBe('Updated Title');
});

test('parseRequest handles empty request', function () {
    $textSetting = new Text(
        key: 'name',
        title: 'Name',
        description: null,
        defaultValue: 'John',
        editable: true,
        isSensitive: false
    );

    $collection = new SettingCollection($textSetting);

    $request = Request::create('/settings', 'POST', []);

    $result = $collection->parseRequest($request);

    expect($result)->toBe($collection)
        ->and($textSetting->value)->toBe('John'); // Unchanged
});

test('parseRequest filters out settings key from regular request', function () {
    $textSetting = new Text(
        key: 'name',
        title: 'Name',
        description: null,
        defaultValue: 'John',
        editable: true,
        isSensitive: false
    );

    $collection = new SettingCollection($textSetting);

    // Request with 'settings' in regular data (should be filtered)
    $request = Request::create('/settings', 'POST', [
        'name' => 'Jane',
        'settings' => 'should be ignored'
    ]);

    $result = $collection->parseRequest($request);

    expect($result)->toBe($collection)
        ->and($textSetting->value)->toBe('Jane');
});

test('file upload without onUpload handler surfaces as collection error, not unhandled exception', function () {
    $fileSetting = new File(
        key: 'avatar',
        title: 'Avatar',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );
    // Deliberately NOT calling $fileSetting->onUpload(...)

    $textSetting = new Text(
        key: 'name',
        title: 'Name',
        description: null,
        defaultValue: 'John',
        editable: true,
        isSensitive: false
    );

    $collection = new SettingCollection($fileSetting, $textSetting);

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');

    // setValues should catch the InvalidSettingState and populate errors,
    // not throw an unhandled exception that crashes the whole batch.
    $collection->setValues([
        'avatar' => [$uploadedFile],
        'name'   => 'Jane',
    ]);

    expect($collection->hasErrors())->toBeTrue()
        ->and($collection->errors['avatar'])->not->toBeEmpty()
        ->and($collection->errors['avatar'][0])->toContain('onUpload')
        // The text setting should still have been processed successfully
        ->and($textSetting->value)->toBe('Jane')
        ->and($collection->errors['name'])->toBeEmpty();
});

test('toArray excludes sensitive settings, toUnsafeArray includes them', function () {
    $public = new Text(
        key: 'site_name',
        title: 'Site name',
        description: null,
        defaultValue: 'My App',
        editable: true,
        isSensitive: false,
    );

    $sensitive = new Text(
        key: 'api_key',
        title: 'API Key',
        description: null,
        defaultValue: 'secret',
        editable: true,
        isSensitive: true,
    );

    $collection = new SettingCollection($public, $sensitive);

    $safe   = $collection->toArray();
    $unsafe = $collection->toUnsafeArray();

    // toArray() includes sensitive settings but redacts their values
    expect($safe['settings'])->toHaveKey('site_name')
        ->and($safe['settings'])->toHaveKey('api_key')
        ->and($safe['settings']['api_key']['value'])->toBeNull()
        ->and($safe['settings']['api_key']['default_value'])->toBeNull()
        ->and($safe['settings']['api_key']['is_sensitive'])->toBeTrue()
        // toUnsafeArray() includes everything with real values
        ->and($unsafe['settings'])->toHaveKey('site_name')
        ->and($unsafe['settings'])->toHaveKey('api_key')
        ->and($unsafe['settings']['api_key']['value'])->toBe('secret');
});

