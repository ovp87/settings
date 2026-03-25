<?php

declare(strict_types=1);

use Oulaa\Settings\Boolean;
use Oulaa\Settings\Exceptions\InvalidSettingState;

test('can be instantiated with required parameters', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: 'A test boolean setting',
        defaultValue: false,
        editable: true,
        isSensitive: false
    );

    expect($boolean)->toBeInstanceOf(Boolean::class)
        ->and($boolean->key)->toBe('test_boolean')
        ->and($boolean->title)->toBe('Test Boolean')
        ->and($boolean->description)->toBe('A test boolean setting')
        ->and($boolean->editable)->toBeTrue()
        ->and($boolean->isSensitive)->toBeFalse()
        ->and($boolean->type)->toBe('boolean');
});

test('initializes with default value when no stored value exists', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: true,
        editable: true,
        isSensitive: false
    );

    expect($boolean->value)->toBeTrue();
});

test('loads stored value from repository', function () {
    // First save a value
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_boolean',
        'value' => json_encode(true),
        'type' => 'boolean',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $boolean = new Boolean(
        key: 'stored_boolean',
        title: 'Stored Boolean',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false
    );

    expect($boolean->value)->toBeTrue();
});

test('can set a new boolean value', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false
    );

    $boolean->setValue(true);

    expect($boolean->value)->toBeTrue();
});

test('validates successfully with valid boolean values', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false
    );

    $boolean->setValue(true);

    expect($boolean->validState)->toBeTrue()
        ->and($boolean->errors)->toBeEmpty();
});

test('can accept custom validation rules', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false,
        rules: ['boolean', 'accepted']
    );

    $boolean->setValue(false);

    expect($boolean->validState)->toBeFalse()
        ->and($boolean->errors)->not->toBeEmpty();
});

test('toArray returns correct structure for non-sensitive setting', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: 'A description',
        defaultValue: true,
        editable: true,
        isSensitive: false
    );

    $array = $boolean->toArray();

    expect($array)->toHaveKeys([
        'key',
        'title',
        'description',
        'value',
        'is_editable',
        'errors',
        'is_valid',
        'is_sensitive',
        'type'
    ])
        ->and($array['key'])->toBe('test_boolean')
        ->and($array['title'])->toBe('Test Boolean')
        ->and($array['description'])->toBe('A description')
        ->and($array['value'])->toBeTrue()
        ->and($array['is_editable'])->toBeTrue()
        ->and($array['is_sensitive'])->toBeFalse()
        ->and($array['type'])->toBe('boolean');
});

test('toArray redacts value and default_value when sensitive', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: true,
        editable: true,
        isSensitive: true
    );

    $boolean->setValue(true);
    $array = $boolean->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array['key'])->toBe('test_boolean')
        ->and($array['type'])->toBe('boolean');
});

test('toUnsafeArray returns data for sensitive setting', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: true,
        editable: true,
        isSensitive: true
    );

    $array = $boolean->toUnsafeArray();

    expect($array)->toHaveKey('value')
        ->and($array['value'])->toBeTrue()
        ->and($array['is_sensitive'])->toBeTrue();
});

test('can save an editable setting', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false
    );

    $boolean->setValue(true);
    $result = $boolean->save();

    expect($result)->toBeInstanceOf(Boolean::class);

    // Verify it was saved to database
    expect(\Illuminate\Support\Facades\DB::table('oulaa_settings')
        ->where('key', 'test_boolean')
        ->exists())->toBeTrue();
});

test('cannot modify a non-editable setting', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: false,
        editable: false,
        isSensitive: false
    );

    // Trying to change the value should throw
    expect(fn() => $boolean->setValue(true))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('non-editable setting can be set to its current value', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: false,
        editable: false,
        isSensitive: false
    );

    // Setting to the same value should work (e.g., form resubmission)
    $result = $boolean->setValue(false);

    expect($result)->toBeInstanceOf(Boolean::class)
        ->and($boolean->value)->toBeFalse();
});

test('cannot save setting with validation errors', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false,
        rules: ['accepted'] // Will fail for false value
    );

    $boolean->setValue(false);

    expect(fn() => $boolean->save())
        ->toThrow(InvalidSettingState::class);
});

test('setValue returns self for method chaining', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false
    );

    $result = $boolean->setValue(true);

    expect($result)->toBe($boolean);
});

test('handles null description', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false
    );

    expect($boolean->description)->toBeNull();
});

test('preserves boolean type for true value', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false
    );

    $boolean->setValue(true);

    expect($boolean->value)->toBeTrue()
        ->and($boolean->value)->toBeBool();
});

test('preserves boolean type for false value', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: true,
        editable: true,
        isSensitive: false
    );

    $boolean->setValue(false);

    expect($boolean->value)->toBeFalse()
        ->and($boolean->value)->toBeBool();
});

test('onAbsentFromRequest sets value to false', function () {
    $boolean = new Boolean(
        key: 'checkbox',
        title: 'Checkbox',
        description: null,
        defaultValue: true,
        editable: true,
        isSensitive: false
    );

    expect($boolean->value)->toBeTrue();

    $boolean->onAbsentFromRequest();

    expect($boolean->value)->toBeFalse();
});

test('onAbsentFromRequest is idempotent when already false', function () {
    $boolean = new Boolean(
        key: 'checkbox',
        title: 'Checkbox',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false
    );

    $boolean->onAbsentFromRequest();

    expect($boolean->value)->toBeFalse();
});

test('updates validation state when value changes', function () {
    $boolean = new Boolean(
        key: 'test_boolean',
        title: 'Test Boolean',
        description: null,
        defaultValue: true,
        editable: true,
        isSensitive: false
    );

    expect($boolean->validState)->toBeTrue();

    $boolean->setValue(false);

    expect($boolean->validState)->toBeTrue()
        ->and($boolean->errors)->toBeEmpty();
});

