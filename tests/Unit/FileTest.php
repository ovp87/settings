<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Oulaa\Settings\File;
use Oulaa\Settings\StoredFile;
use Oulaa\Settings\Exceptions\InvalidSettingState;

beforeEach(function () {
    // Set up a fake storage disk for testing
    Storage::fake('test-disk');
});

test('can be instantiated with required parameters', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: 'A test file setting',
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    expect($file)->toBeInstanceOf(File::class)
        ->and($file->key)->toBe('test_file')
        ->and($file->title)->toBe('Test File')
        ->and($file->description)->toBe('A test file setting')
        ->and($file->editable)->toBeTrue()
        ->and($file->isSensitive)->toBeFalse()
        ->and($file->type)->toBe('file')
        ->and($file->maxFiles)->toBe(1);
});

test('initializes with null value when no stored value exists', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    expect($file->value)->toBeNull();
});

test('initializes with default value array of StoredFile', function () {
    $defaultFile = new StoredFile(
        path: 'uploads/default.pdf',
        originalName: 'default.pdf',
        mime: 'application/pdf',
        size: 1024
    );

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$defaultFile],
        editable: true,
        isSensitive: false
    );

    expect($file->value)->toBeArray()
        ->and($file->value)->toHaveCount(1)
        ->and($file->value[0])->toBe($defaultFile);
});

test('loads stored value from repository', function () {
    $storedFiles = [
        [
            'path' => 'uploads/stored.jpg',
            'original_name' => 'photo.jpg',
            'mime' => 'image/jpeg',
            'size' => 2048
        ]
    ];

    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_file',
        'value' => json_encode($storedFiles),
        'type' => 'file',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $file = new File(
        key: 'stored_file',
        title: 'Stored File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    expect($file->value)->toBeArray()
        ->and($file->value)->toHaveCount(1)
        ->and($file->value[0])->toBeInstanceOf(StoredFile::class)
        ->and($file->value[0]->path)->toBe('uploads/stored.jpg');
});

test('can set upload handler', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $handler = function (UploadedFile $uploadedFile, string $key): StoredFile {
        return new StoredFile(
            path: 'uploads/test.jpg',
            originalName: $uploadedFile->getClientOriginalName(),
            mime: $uploadedFile->getMimeType(),
            size: $uploadedFile->getSize()
        );
    };

    $result = $file->onUpload($handler);

    expect($result)->toBe($file); // Test method chaining
});

test('can set delete handler', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $handler = function (StoredFile $fileValue, string $key): void {
        // Delete file logic
    };

    $result = $file->onDelete($handler);

    expect($result)->toBe($file); // Test method chaining
});

test('setValue accepts UploadedFile for new upload', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );
    $file->onUpload(fn($f, $key) => new StoredFile("uploads/{$f->hashName()}", $f->getClientOriginalName(), $f->getMimeType(), $f->getSize()));

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');

    $file->setValue($uploadedFile);

    // Value should remain null until save() is called
    expect($file->value)->toBeNull();
});

test('setValue accepts StoredFile for existing file', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $existingFile = new StoredFile(
        path: 'uploads/existing.jpg',
        originalName: 'existing.jpg',
        mime: 'image/jpeg',
        size: 1024
    );

    $file->setValue($existingFile);

    expect($file->value)->toBeArray()
        ->and($file->value)->toHaveCount(1)
        ->and($file->value[0])->toBe($existingFile);
});

test('setValue accepts array of StoredFiles', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxFiles: 3
    );

    $files = [
        new StoredFile('uploads/file1.jpg', 'file1.jpg', 'image/jpeg', 1024),
        new StoredFile('uploads/file2.jpg', 'file2.jpg', 'image/jpeg', 2048),
    ];

    $file->setValue($files);

    expect($file->value)->toHaveCount(2);
});

test('setValue accepts mixed UploadedFiles and StoredFiles', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxFiles: 3
    );
    $file->onUpload(fn($f, $key) => new StoredFile("uploads/{$f->hashName()}", $f->getClientOriginalName(), $f->getMimeType(), $f->getSize()));

    $existingFile = new StoredFile('uploads/existing.jpg', 'existing.jpg', 'image/jpeg', 1024);
    $newUpload = UploadedFile::fake()->image('new.jpg');

    $file->setValue([$existingFile, $newUpload]);

    expect($file->value)->toHaveCount(1) // Only existing file in value
        ->and($file->value[0])->toBe($existingFile);
});

test('setValue throws immediately when uploads submitted without upload handler', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');

    expect(fn() => $file->setValue($uploadedFile))
        ->toThrow(InvalidSettingState::class, "call onUpload() before submitting files");
});

test('setValue can be set to null to remove all files', function () {
    $existingFile = new StoredFile('uploads/file.jpg', 'file.jpg', 'image/jpeg', 1024);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$existingFile],
        editable: true,
        isSensitive: false
    );

    $file->setValue(null);

    expect($file->value)->toBeNull();
});

test('validates max file count', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxFiles: 2
    );
    $file->onUpload(fn($f, $key) => new StoredFile("uploads/{$f->hashName()}", $f->getClientOriginalName(), $f->getMimeType(), $f->getSize()));

    $files = [
        UploadedFile::fake()->image('file1.jpg'),
        UploadedFile::fake()->image('file2.jpg'),
        UploadedFile::fake()->image('file3.jpg'),
    ];

    $file->setValue($files);

    expect($file->validState)->toBeFalse()
        ->and($file->errors)->toContain('Too many files. Max: 2');
});

test('validates accepted MIME types for uploads', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        accept: ['image/jpeg', 'image/png']
    );
    $file->onUpload(fn($f, $key) => new StoredFile("uploads/{$f->hashName()}", $f->getClientOriginalName(), $f->getMimeType(), $f->getSize()));

    $pdfFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

    $file->setValue($pdfFile);

    expect($file->validState)->toBeFalse()
        ->and($file->errors)->not->toBeEmpty();
});

test('validates accepted MIME types for existing files', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        accept: ['image/jpeg', 'image/png']
    );

    $pdfFile = new StoredFile('uploads/doc.pdf', 'doc.pdf', 'application/pdf', 1024);

    $file->setValue($pdfFile);

    expect($file->validState)->toBeFalse();
});

test('validation passes with accepted MIME types', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        accept: ['image/jpeg', 'image/png']
    );

    $jpegFile = new StoredFile('uploads/photo.jpg', 'photo.jpg', 'image/jpeg', 1024);

    $file->setValue($jpegFile);

    expect($file->validState)->toBeTrue()
        ->and($file->errors)->toBeEmpty();
});

test('can save with upload handler', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        // Simulate storing file
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);

        return new StoredFile(
            path: $path,
            originalName: $upload->getClientOriginalName(),
            mime: $upload->getMimeType(),
            size: $upload->getSize()
        );
    });

    $file->setValue($uploadedFile);
    $file->save();

    expect($file->value)->toBeArray()
        ->and($file->value)->toHaveCount(1)
        ->and($file->value[0])->toBeInstanceOf(StoredFile::class);
});

test('cannot save with uploads without upload handler', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');

    // Since H3 fix: the error is now raised at setValue() time, not save() time.
    expect(fn() => $file->setValue($uploadedFile))
        ->toThrow(InvalidSettingState::class, 'call onUpload() before submitting files');
});

test('tracks files for deletion when removed', function () {
    $file1 = new StoredFile('uploads/file1.jpg', 'file1.jpg', 'image/jpeg', 1024);
    $file2 = new StoredFile('uploads/file2.jpg', 'file2.jpg', 'image/jpeg', 2048);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$file1, $file2],
        editable: true,
        isSensitive: false,
        maxFiles: 3
    );

    $deleteCalled = false;
    $deletedFile = null;

    $file->onDelete(function (StoredFile $fileValue, string $key) use (&$deleteCalled, &$deletedFile) {
        $deleteCalled = true;
        $deletedFile = $fileValue;
    });

    // Remove file1, keep file2
    $file->setValue([$file2]);
    $file->save();

    expect($deleteCalled)->toBeTrue()
        ->and($deletedFile)->toBe($file1);
});

test('can save without delete handler', function () {
    $file1 = new StoredFile('uploads/file1.jpg', 'file1.jpg', 'image/jpeg', 1024);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$file1],
        editable: true,
        isSensitive: false
    );

    // Remove all files, but no delete handler set
    $file->setValue(null);

    // Should not throw
    $result = $file->save();

    expect($result)->toBeInstanceOf(File::class);
});

test('toArray returns correct structure', function () {
    $fileValue = new StoredFile('uploads/test.jpg', 'test.jpg', 'image/jpeg', 1024);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: 'A description',
        defaultValue: [$fileValue],
        editable: true,
        isSensitive: false,
        accept: ['image/jpeg', 'image/png'],
        maxFiles: 5,
    );

    $array = $file->toArray();

    expect($array)->toHaveKeys([
        'key',
        'title',
        'description',
        'value',
        'is_editable',
        'errors',
        'is_valid',
        'is_sensitive',
        'type',
        'max_files',
        'max_size',
        'accept'
    ])
        ->and($array['key'])->toBe('test_file')
        ->and($array['max_files'])->toBe(5)
        ->and($array['accept'])->toBe(['image/jpeg', 'image/png'])
        ->and($array['value'])->toBeArray()
        ->and($array['value'][0])->toHaveKey('path');
});

test('toArray redacts value, default_value, and type-specific keys when sensitive', function () {
    $file = new File(
        key: 'sensitive_file',
        title: 'Sensitive File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: true
    );

    $array = $file->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array['key'])->toBe('sensitive_file')
        ->and($array)->not->toHaveKey('accept')
        ->and($array)->not->toHaveKey('max_files');
});

test('toUnsafeArray returns data for sensitive setting', function () {
    $fileValue = new StoredFile('uploads/secret.pdf', 'secret.pdf', 'application/pdf', 1024);

    $file = new File(
        key: 'sensitive_file',
        title: 'Sensitive File',
        description: null,
        defaultValue: [$fileValue],
        editable: true,
        isSensitive: true
    );

    $array = $file->toUnsafeArray();

    expect($array)->toHaveKey('value')
        ->and($array['is_sensitive'])->toBeTrue();
});

test('cannot modify a non-editable setting', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: false,
        isSensitive: false
    );

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');

    expect(fn() => $file->setValue($uploadedFile))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('non-editable setting can be set to its current value', function () {
    $fileValue = new StoredFile('uploads/existing.jpg', 'existing.jpg', 'image/jpeg', 1024);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$fileValue],
        editable: false,
        isSensitive: false
    );

    // Setting to same value should work
    $result = $file->setValue([$fileValue]);

    expect($result)->toBeInstanceOf(File::class)
        ->and($file->value)->toHaveCount(1);
});

test('StoredFile structure and serialization', function () {
    $fileValue = new StoredFile(
        path: 'uploads/test.jpg',
        originalName: 'photo.jpg',
        mime: 'image/jpeg',
        size: 2048
    );

    expect($fileValue->path)->toBe('uploads/test.jpg')
        ->and($fileValue->originalName)->toBe('photo.jpg')
        ->and($fileValue->mime)->toBe('image/jpeg')
        ->and($fileValue->size)->toBe(2048);

    $array = $fileValue->toArray();

    expect($array)->toHaveKeys(['path', 'original_name', 'mime', 'size'])
        ->and($array['path'])->toBe('uploads/test.jpg')
        ->and($array['original_name'])->toBe('photo.jpg')
        ->and($array['mime'])->toBe('image/jpeg')
        ->and($array['size'])->toBe(2048);
});

test('can handle multiple file uploads', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxFiles: 3
    );

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);
        return new StoredFile($path, $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $uploads = [
        UploadedFile::fake()->image('photo1.jpg'),
        UploadedFile::fake()->image('photo2.jpg'),
    ];

    $file->setValue($uploads);
    $file->save();

    expect($file->value)->toHaveCount(2);
});

test('can add files to existing uploads', function () {
    $existing = new StoredFile('uploads/existing.jpg', 'existing.jpg', 'image/jpeg', 1024);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$existing],
        editable: true,
        isSensitive: false,
        maxFiles: 3
    );

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);
        return new StoredFile($path, $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $newUpload = UploadedFile::fake()->image('new.jpg');

    $file->setValue([$existing, $newUpload]);
    $file->save();

    expect($file->value)->toHaveCount(2);
});

test('can replace all files', function () {
    $existing = new StoredFile('uploads/old.jpg', 'old.jpg', 'image/jpeg', 1024);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$existing],
        editable: true,
        isSensitive: false
    );

    $deleteWasCalled = false;

    $file->onDelete(function () use (&$deleteWasCalled) {
        $deleteWasCalled = true;
    });

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);
        return new StoredFile($path, $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $newUpload = UploadedFile::fake()->image('new.jpg');

    $file->setValue($newUpload);
    $file->save();

    expect($deleteWasCalled)->toBeTrue()
        ->and($file->value)->toHaveCount(1)
        ->and($file->value[0]->originalName)->toBe('new.jpg');
});

test('handles array representation from database', function () {
    $arrayRepresentation = [
        'path' => 'uploads/file.jpg',
        'original_name' => 'photo.jpg',
        'mime' => 'image/jpeg',
        'size' => 1024
    ];

    // defaultValue simulates the file having been previously stored (e.g. loaded from DB).
    // Array representations submitted via HTTP are verified against stored paths — this
    // prevents a user from injecting arbitrary file paths through the JSON body.
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$arrayRepresentation],
        editable: true,
        isSensitive: false
    );

    // Wrap in array since setValue expects array of files
    $file->setValue([$arrayRepresentation]);

    expect($file->value)->toBeArray()
        ->and($file->value)->toHaveCount(1)
        ->and($file->value[0])->toBeInstanceOf(StoredFile::class)
        ->and($file->value[0]->path)->toBe('uploads/file.jpg');
});

test('can save and reload value', function () {
    $file = new File(
        key: 'test_persist',
        title: 'Test Persistence',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);
        return new StoredFile($path, $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');
    $file->setValue($uploadedFile);
    $file->save();

    // Create new instance with same key
    $reloaded = new File(
        key: 'test_persist',
        title: 'Test Persistence',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    expect($reloaded->value)->toBeArray()
        ->and($reloaded->value)->toHaveCount(1)
        ->and($reloaded->value[0])->toBeInstanceOf(StoredFile::class);
});

test('handles null accept (all MIME types allowed)', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        accept: null
    );

    $pdfFile = new StoredFile('uploads/doc.pdf', 'doc.pdf', 'application/pdf', 1024);
    $file->setValue($pdfFile);

    expect($file->validState)->toBeTrue();
});

test('handles empty array for value', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $file->setValue([]);

    expect($file->value)->toBeNull();
});

test('maxFiles defaults to 1', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    expect($file->maxFiles)->toBe(1);
});

test('can set custom maxFiles', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxFiles: 10
    );

    expect($file->maxFiles)->toBe(10);
});

test('upload handler receives correct parameters', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $receivedFile = null;
    $receivedKey = null;

    $file->onUpload(function (UploadedFile $upload, string $key) use (&$receivedFile, &$receivedKey): StoredFile {
        $receivedFile = $upload;
        $receivedKey = $key;

        return new StoredFile('uploads/test.jpg', $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');
    $file->setValue($uploadedFile);
    $file->save();

    expect($receivedFile)->toBe($uploadedFile)
        ->and($receivedKey)->toBe('test_file');
});

test('delete handler receives correct parameters', function () {
    $fileToDelete = new StoredFile('uploads/old.jpg', 'old.jpg', 'image/jpeg', 1024);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$fileToDelete],
        editable: true,
        isSensitive: false
    );

    $receivedStoredFile = null;
    $receivedKey = null;

    $file->onDelete(function (StoredFile $fileValue, string $key) use (&$receivedStoredFile, &$receivedKey) {
        $receivedStoredFile = $fileValue;
        $receivedKey = $key;
    });

    $file->setValue(null);
    $file->save();

    expect($receivedStoredFile)->toBe($fileToDelete)
        ->and($receivedKey)->toBe('test_file');
});

test('upload handler must return StoredFile', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $file->onUpload(function (UploadedFile $upload, string $key) {
        return "not a StoredFile"; // Wrong return type
    });

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');
    $file->setValue($uploadedFile);

    expect(fn() => $file->save())
        ->toThrow(InvalidSettingState::class, 'must return a StoredFile');
});

test('validates multiple files against max count', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxFiles: 2
    );

    $existing = new StoredFile('uploads/existing.jpg', 'existing.jpg', 'image/jpeg', 1024);

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        return new StoredFile('uploads/new.jpg', $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $newUploads = [
        UploadedFile::fake()->image('photo1.jpg'),
        UploadedFile::fake()->image('photo2.jpg'),
    ];

    $file->setValue([$existing, ...$newUploads]);

    expect($file->validState)->toBeFalse()
        ->and($file->errors)->toContain('Too many files. Max: 2');
});

test('handles common image MIME types', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        accept: ['image/jpeg', 'image/png', 'image/gif', 'image/webp']
    );

    $jpegFile = new StoredFile('uploads/photo.jpg', 'photo.jpg', 'image/jpeg', 1024);
    $file->setValue($jpegFile);
    expect($file->validState)->toBeTrue();

    $pngFile = new StoredFile('uploads/image.png', 'image.png', 'image/png', 2048);
    $file->setValue($pngFile);
    expect($file->validState)->toBeTrue();
});

test('handles document MIME types', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        accept: ['application/pdf', 'application/msword']
    );

    $pdfFile = new StoredFile('uploads/doc.pdf', 'doc.pdf', 'application/pdf', 5000);
    $file->setValue($pdfFile);

    expect($file->validState)->toBeTrue();
});

test('upload handler is called for each pending file', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxFiles: 3
    );

    $callCount = 0;
    $receivedFiles = [];

    $file->onUpload(function (UploadedFile $upload, string $key) use (&$callCount, &$receivedFiles): StoredFile {
        $callCount++;
        $receivedFiles[] = $upload->getClientOriginalName();
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);
        return new StoredFile($path, $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $uploads = [
        UploadedFile::fake()->image('photo1.jpg'),
        UploadedFile::fake()->image('photo2.jpg'),
        UploadedFile::fake()->image('photo3.jpg'),
    ];

    $file->setValue($uploads);
    $file->save();

    expect($callCount)->toBe(3)
        ->and($receivedFiles)->toHaveCount(3)
        ->and($receivedFiles)->toContain('photo1.jpg')
        ->and($receivedFiles)->toContain('photo2.jpg')
        ->and($receivedFiles)->toContain('photo3.jpg');
});

test('delete handler is called for each deleted file', function () {
    $file1 = new StoredFile('uploads/file1.jpg', 'file1.jpg', 'image/jpeg', 1024);
    $file2 = new StoredFile('uploads/file2.jpg', 'file2.jpg', 'image/jpeg', 2048);
    $file3 = new StoredFile('uploads/file3.jpg', 'file3.jpg', 'image/jpeg', 3072);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$file1, $file2, $file3],
        editable: true,
        isSensitive: false,
        maxFiles: 5
    );

    $callCount = 0;
    $deletedPaths = [];

    $file->onDelete(function (StoredFile $fileValue, string $key) use (&$callCount, &$deletedPaths) {
        $callCount++;
        $deletedPaths[] = $fileValue->path;
    });

    // Keep only file2
    $file->setValue([$file2]);
    $file->save();

    expect($callCount)->toBe(2)
        ->and($deletedPaths)->toHaveCount(2)
        ->and($deletedPaths)->toContain('uploads/file1.jpg')
        ->and($deletedPaths)->toContain('uploads/file3.jpg')
        ->and($deletedPaths)->not->toContain('uploads/file2.jpg');
});

test('clears pending uploads and deletion queue after save', function () {
    $existing = new StoredFile('uploads/old.jpg', 'old.jpg', 'image/jpeg', 1024);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$existing],
        editable: true,
        isSensitive: false,
        maxFiles: 2
    );

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);
        return new StoredFile($path, $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $file->onDelete(function (StoredFile $fileValue, string $key) {
        // Delete handler
    });

    $newUpload = UploadedFile::fake()->image('new.jpg');

    // First save: upload new, delete old
    $file->setValue($newUpload);
    $file->save();

    // Second setValue should not trigger old deletions
    $file->setValue($file->value); // Set to current value
    $file->save(); // Should not throw or re-delete

    expect($file->value)->toHaveCount(1);
});

test('upload handler exception is propagated', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        throw new \RuntimeException('Upload failed!');
    });

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');
    $file->setValue($uploadedFile);

    expect(fn() => $file->save())
        ->toThrow(RuntimeException::class, 'Upload failed!');
});

test('delete handler exception is logged not thrown', function () {
    $existing = new StoredFile('uploads/file.jpg', 'file.jpg', 'image/jpeg', 1024);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$existing],
        editable: true,
        isSensitive: false
    );

    $file->onDelete(function (StoredFile $fileValue, string $key) {
        throw new \RuntimeException('Delete failed!');
    });

    $file->setValue(null);

    // Delete handler failures are caught and logged, not thrown,
    // because they run in afterCommit — the save itself succeeds.
    \Illuminate\Support\Facades\Log::shouldReceive('error')
        ->once()
        ->withArgs(fn ($msg) => str_contains($msg, 'Delete failed!'));

    $file->save();
});

test('save returns self for method chaining', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $fileValue = new StoredFile('uploads/test.jpg', 'test.jpg', 'image/jpeg', 1024);
    $file->setValue($fileValue);

    $result = $file->save();

    expect($result)->toBe($file);
});

test('onUpload handler must be registered before setValue with uploads', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);
        return new StoredFile($path, $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');
    $file->setValue($uploadedFile);
    $file->save();

    expect($file->value)->toBeArray()
        ->and($file->value)->toHaveCount(1);
});

test('handles invalid array structure gracefully', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    // Array missing required fields
    $invalidArray = [
        ['path' => 'uploads/file.jpg'], // Missing other fields
    ];

    $file->setValue($invalidArray);

    // Should result in null (invalid structure filtered out)
    expect($file->value)->toBeNull();
});

test('multiple consecutive saves work correctly', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);
        return new StoredFile($path, $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    // First save
    $upload1 = UploadedFile::fake()->image('photo1.jpg');
    $file->setValue($upload1);
    $file->save();

    expect($file->value)->toHaveCount(1);

    // Second save with different file
    $upload2 = UploadedFile::fake()->image('photo2.jpg');
    $file->setValue($upload2);
    $file->save();

    expect($file->value)->toHaveCount(1)
        ->and($file->value[0]->originalName)->toBe('photo2.jpg');
});

test('upload handler is called once per file even with multiple pending', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxFiles: 5
    );

    $calls = [];

    $file->onUpload(function (UploadedFile $upload, string $key) use (&$calls): StoredFile {
        $calls[] = $upload->getClientOriginalName();
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);
        return new StoredFile($path, $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $file->setValue([
        UploadedFile::fake()->image('a.jpg'),
        UploadedFile::fake()->image('b.jpg'),
    ]);

    $file->save();

    expect($calls)->toBe(['a.jpg', 'b.jpg'])
        ->and($file->value)->toHaveCount(2);
});

test('validates StoredFile serialization to database format', function () {
    $fileValue = new StoredFile('uploads/test.jpg', 'test.jpg', 'image/jpeg', 1024);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$fileValue],
        editable: true,
        isSensitive: false
    );

    $file->save();

    // Check database contains array representation
    $record = \Illuminate\Support\Facades\DB::table('oulaa_settings')
        ->where('key', 'test_file')
        ->first();

    $storedValue = json_decode($record->value, true);

    expect($storedValue)->toBeArray()
        ->and($storedValue[0])->toHaveKey('path')
        ->and($storedValue[0])->toHaveKey('original_name')
        ->and($storedValue[0])->toHaveKey('mime')
        ->and($storedValue[0])->toHaveKey('size')
        ->and($storedValue[0]['path'])->toBe('uploads/test.jpg');
});

test('value remains as StoredFile objects after save', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $file->onUpload(function (UploadedFile $upload, string $key): StoredFile {
        $path = Storage::disk('test-disk')->putFile('uploads', $upload);
        return new StoredFile($path, $upload->getClientOriginalName(), $upload->getMimeType(), $upload->getSize());
    });

    $uploadedFile = UploadedFile::fake()->image('photo.jpg');
    $file->setValue($uploadedFile);
    $file->save();

    // Value should still be StoredFile objects, not arrays
    expect($file->value[0])->toBeInstanceOf(StoredFile::class);
});

test('validates file size when maxSize is set', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxSize: 1024 * 1024 // 1MB
    );
    $file->onUpload(fn($f, $key) => new StoredFile("uploads/{$f->hashName()}", $f->getClientOriginalName(), $f->getMimeType(), $f->getSize()));

    // Create a fake file larger than 1MB
    $largeFile = UploadedFile::fake()->create('large.pdf', 2048); // 2MB

    $file->setValue($largeFile);

    expect($file->validState)->toBeFalse()
        ->and($file->errors)->toHaveCount(1)
        ->and($file->errors[0])->toContain('too large');
});

test('accepts file within maxSize limit', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxSize: 1024 * 1024 * 5 // 5MB
    );
    $file->onUpload(fn($f, $key) => new StoredFile("uploads/{$f->hashName()}", $f->getClientOriginalName(), $f->getMimeType(), $f->getSize()));

    // Create a fake file smaller than 5MB
    $smallFile = UploadedFile::fake()->create('small.pdf', 1024); // 1MB

    $file->setValue($smallFile);

    expect($file->validState)->toBeTrue()
        ->and($file->errors)->toBeEmpty();
});

test('maxSize validation works with multiple files', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxFiles: 3,
        maxSize: 1024 * 1024 // 1MB per file
    );
    $file->onUpload(fn($f, $key) => new StoredFile("uploads/{$f->hashName()}", $f->getClientOriginalName(), $f->getMimeType(), $f->getSize()));

    $file->setValue([
        UploadedFile::fake()->create('file1.pdf', 500), // 500KB - OK
        UploadedFile::fake()->create('file2.pdf', 800), // 800KB - OK
        UploadedFile::fake()->create('file3.pdf', 2048), // 2MB - TOO LARGE
    ]);

    expect($file->validState)->toBeFalse()
        ->and($file->errors)->toHaveCount(1)
        ->and($file->errors[0])->toContain('file3.pdf')
        ->and($file->errors[0])->toContain('too large');
});

test('maxSize null allows any file size', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxSize: null // No limit
    );
    $file->onUpload(fn($f, $key) => new StoredFile("uploads/{$f->hashName()}", $f->getClientOriginalName(), $f->getMimeType(), $f->getSize()));

    // Create a very large fake file
    $hugeFile = UploadedFile::fake()->create('huge.pdf', 50000); // 50MB

    $file->setValue($hugeFile);

    // Should be valid since no maxSize is set
    expect($file->validState)->toBeTrue()
        ->and($file->errors)->toBeEmpty();
});

test('toArray includes maxSize', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        maxSize: 1024 * 1024 * 10 // 10MB
    );

    $array = $file->toArray();

    expect($array)->toHaveKey('max_size')
        ->and($array['max_size'])->toBe(1024 * 1024 * 10);
});

test('maxSize default is null allowing any size', function () {
    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
        // maxSize not specified
    );

    $array = $file->toArray();

    expect($array['max_size'])->toBeNull();
});

test('onUrl generates url dynamically at serialisation time', function () {
    $stored = new StoredFile('uploads/photo.jpg', 'photo.jpg', 'image/jpeg', 2048);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$stored],
        editable: true,
        isSensitive: false
    );

    $file->onUrl(fn(StoredFile $f, string $key) => "https://cdn.example.com/{$f->path}");

    $array = $file->toArray();

    expect($array['value'][0]['url'])->toBe('https://cdn.example.com/uploads/photo.jpg');
});

test('without onUrl, url is absent from serialised value when not stored', function () {
    $stored = new StoredFile('uploads/photo.jpg', 'photo.jpg', 'image/jpeg', 2048);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$stored],
        editable: true,
        isSensitive: false
    );

    $array = $file->toArray();

    // No url stored and no onUrl handler — url key should be absent
    expect($array['value'][0])->not->toHaveKey('url');
});

test('onUrl returning array populates urls map instead of url', function () {
    $stored = new StoredFile('uploads/photo.jpg', 'photo.jpg', 'image/jpeg', 2048);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$stored],
        editable: true,
        isSensitive: false
    );

    $file->onUrl(fn(StoredFile $f, string $key) => [
        'original' => "https://cdn.example.com/{$f->path}",
        'mobile'   => "https://cdn.example.com/mobile/{$f->path}",
        'desktop'  => "https://cdn.example.com/desktop/{$f->path}",
    ]);

    $array = $file->toArray();

    expect($array['value'][0])
        ->not->toHaveKey('url')
        ->toHaveKey('urls')
        ->and($array['value'][0]['urls']['original'])->toBe('https://cdn.example.com/uploads/photo.jpg')
        ->and($array['value'][0]['urls']['mobile'])->toBe('https://cdn.example.com/mobile/uploads/photo.jpg')
        ->and($array['value'][0]['urls']['desktop'])->toBe('https://cdn.example.com/desktop/uploads/photo.jpg');
});

test('onUrl returning string still sets url, not urls', function () {
    $stored = new StoredFile('uploads/photo.jpg', 'photo.jpg', 'image/jpeg', 2048);

    $file = new File(
        key: 'test_file',
        title: 'Test File',
        description: null,
        defaultValue: [$stored],
        editable: true,
        isSensitive: false
    );

    $file->onUrl(fn(StoredFile $f, string $key) => "https://cdn.example.com/{$f->path}");

    $array = $file->toArray();

    expect($array['value'][0])
        ->toHaveKey('url')
        ->not->toHaveKey('urls')
        ->and($array['value'][0]['url'])->toBe('https://cdn.example.com/uploads/photo.jpg');
});

test('StoredFile meta is persisted and round-tripped through serialisation', function () {
    $stored = new StoredFile(
        path: 'uploads/photo.jpg',
        originalName: 'photo.jpg',
        mime: 'image/jpeg',
        size: 2048,
        meta: ['uuid' => 'abc-123', 'collection' => 'avatars'],
    );

    $array = $stored->toArray();

    expect($array)->toHaveKey('meta')
        ->and($array['meta']['uuid'])->toBe('abc-123')
        ->and($array['meta']['collection'])->toBe('avatars');

    $restored = StoredFile::fromArray($array);

    expect($restored->meta['uuid'])->toBe('abc-123')
        ->and($restored->meta['collection'])->toBe('avatars');
});

test('StoredFile meta is absent from serialised value when empty', function () {
    $stored = new StoredFile('uploads/photo.jpg', 'photo.jpg', 'image/jpeg', 2048);

    expect($stored->toArray())->not->toHaveKey('meta');
});
