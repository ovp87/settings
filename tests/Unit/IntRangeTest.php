<?php

declare(strict_types=1);

use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\IntRange;

test('can be instantiated with required parameters', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: 'A test int range setting',
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    expect($intRange)->toBeInstanceOf(IntRange::class)
        ->and($intRange->key)->toBe('test_int_range')
        ->and($intRange->title)->toBe('Test Int Range')
        ->and($intRange->description)->toBe('A test int range setting')
        ->and($intRange->min)->toBe(0)
        ->and($intRange->max)->toBe(100)
        ->and($intRange->editable)->toBeTrue()
        ->and($intRange->isSensitive)->toBeFalse()
        ->and($intRange->type)->toBe('int_range');
});

test('initializes with default value when no stored value exists', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 1,
        max: 10,
        defaultValue: 5,
        editable: true,
        isSensitive: false
    );

    expect($intRange->value)->toBe(5);
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_int_range',
        'value' => json_encode(75),
        'type' => 'int_range',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $intRange = new IntRange(
        key: 'stored_int_range',
        title: 'Stored Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    expect($intRange->value)->toBe(75);
});

test('can set an integer value', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(75);

    expect($intRange->value)->toBe(75);
});

test('automatically casts string to integer', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue('42');

    expect($intRange->value)->toBe(42)
        ->and($intRange->value)->toBeInt();
});

test('validates value is within min and max', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 10,
        max: 20,
        defaultValue: 15,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(15);

    expect($intRange->validState)->toBeTrue()
        ->and($intRange->errors)->toBeEmpty();
});

test('validation fails when value is below minimum', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 10,
        max: 20,
        defaultValue: 15,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(5);

    expect($intRange->validState)->toBeFalse()
        ->and($intRange->errors)->not->toBeEmpty();
});

test('validation fails when value is above maximum', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 10,
        max: 20,
        defaultValue: 15,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(25);

    expect($intRange->validState)->toBeFalse()
        ->and($intRange->errors)->not->toBeEmpty();
});

test('value at minimum boundary is valid', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 10,
        max: 20,
        defaultValue: 15,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(10);

    expect($intRange->validState)->toBeTrue()
        ->and($intRange->value)->toBe(10);
});

test('value at maximum boundary is valid', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 10,
        max: 20,
        defaultValue: 15,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(20);

    expect($intRange->validState)->toBeTrue()
        ->and($intRange->value)->toBe(20);
});

test('throws exception when min is greater than max', function () {
    expect(fn() => new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 100,
        max: 10,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    ))->toThrow(InvalidArgumentException::class, 'min can not be larger than max');
});

test('can use negative values', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: -50,
        max: 50,
        defaultValue: 0,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(-25);

    expect($intRange->value)->toBe(-25)
        ->and($intRange->validState)->toBeTrue();
});

test('can use zero as value', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: -10,
        max: 10,
        defaultValue: 0,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(0);

    expect($intRange->value)->toBe(0)
        ->and($intRange->validState)->toBeTrue();
});

test('supports min and max labels for UI', function () {
    $intRange = new IntRange(
        key: 'volume',
        title: 'Volume',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false,
        minLabel: 'Mute',
        maxLabel: 'Max'
    );

    expect($intRange->minLabel)->toBe('Mute')
        ->and($intRange->maxLabel)->toBe('Max');
});

test('min and max labels can be null', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false,
        minLabel: null,
        maxLabel: null
    );

    expect($intRange->minLabel)->toBeNull()
        ->and($intRange->maxLabel)->toBeNull();
});

test('toArray returns correct structure for non-sensitive setting', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: 'A description',
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false,
        minLabel: 'Min',
        maxLabel: 'Max'
    );

    $array = $intRange->toArray();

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
        'min',
        'max',
        'min_label',
        'max_label'
    ])
        ->and($array['key'])->toBe('test_int_range')
        ->and($array['title'])->toBe('Test Int Range')
        ->and($array['description'])->toBe('A description')
        ->and($array['value'])->toBe(50)
        ->and($array['is_editable'])->toBeTrue()
        ->and($array['is_sensitive'])->toBeFalse()
        ->and($array['type'])->toBe('int_range')
        ->and($array['min'])->toBe(0)
        ->and($array['max'])->toBe(100)
        ->and($array['min_label'])->toBe('Min')
        ->and($array['max_label'])->toBe('Max');
});

test('toArray redacts value, default_value, and type-specific keys when sensitive', function () {
    $intRange = new IntRange(
        key: 'sensitive_count',
        title: 'Sensitive Count',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: true
    );

    $array = $intRange->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array['key'])->toBe('sensitive_count')
        ->and($array)->not->toHaveKey('min')
        ->and($array)->not->toHaveKey('max');
});

test('toUnsafeArray returns data for sensitive setting', function () {
    $intRange = new IntRange(
        key: 'sensitive_count',
        title: 'Sensitive Count',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 75,
        editable: true,
        isSensitive: true
    );

    $array = $intRange->toUnsafeArray();

    expect($array)->toHaveKey('value')
        ->and($array['value'])->toBe(75)
        ->and($array['is_sensitive'])->toBeTrue();
});

test('can save an editable setting', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(75);
    $result = $intRange->save();

    expect($result)->toBeInstanceOf(IntRange::class);

    // Verify it was saved to database
    $record = \Illuminate\Support\Facades\DB::table('oulaa_settings')
        ->where('key', 'test_int_range')
        ->first();

    expect($record)->not->toBeNull()
        ->and(json_decode($record->value))->toBe(75);
});

test('cannot modify a non-editable setting', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: false,
        isSensitive: false
    );

    // Trying to change the value should throw
    expect(fn() => $intRange->setValue(75))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('non-editable setting can be set to its current value', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: false,
        isSensitive: false
    );

    // Setting to the same value should work (e.g., form resubmission)
    $result = $intRange->setValue(50);

    expect($result)->toBeInstanceOf(IntRange::class)
        ->and($intRange->value)->toBe(50);
});

test('cannot save setting with validation errors', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 10,
        max: 20,
        defaultValue: 15,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(25); // Out of range

    expect(fn() => $intRange->save())
        ->toThrow(InvalidSettingState::class);
});

test('setValue returns self for method chaining', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    $result = $intRange->setValue(75);

    expect($result)->toBe($intRange);
});

test('handles null description', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    expect($intRange->description)->toBeNull();
});

test('preserves integer type for value', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(42);

    expect($intRange->value)->toBe(42)
        ->and($intRange->value)->toBeInt();
});

test('updates validation state when value changes', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    expect($intRange->validState)->toBeTrue();

    $intRange->setValue(75);

    expect($intRange->validState)->toBeTrue()
        ->and($intRange->errors)->toBeEmpty();
});

test('can save and reload value', function () {
    $intRange = new IntRange(
        key: 'test_persist',
        title: 'Test Persistence',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(88);
    $intRange->save();

    // Create a new instance with the same key
    $reloaded = new IntRange(
        key: 'test_persist',
        title: 'Test Persistence',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    expect($reloaded->value)->toBe(88);
});

test('can handle percentage range 0-100', function () {
    $percentage = new IntRange(
        key: 'percentage',
        title: 'Percentage',
        description: 'A percentage value',
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false,
        minLabel: '0%',
        maxLabel: '100%'
    );

    $percentage->setValue(75);

    expect($percentage->value)->toBe(75)
        ->and($percentage->validState)->toBeTrue();
});

test('can handle age range', function () {
    $age = new IntRange(
        key: 'age',
        title: 'Age',
        description: 'User age',
        min: 0,
        max: 120,
        defaultValue: 25,
        editable: true,
        isSensitive: false,
        minLabel: 'Newborn',
        maxLabel: 'Max Age'
    );

    $age->setValue(30);

    expect($age->value)->toBe(30)
        ->and($age->validState)->toBeTrue();
});

test('can handle year range', function () {
    $year = new IntRange(
        key: 'year',
        title: 'Year',
        description: 'Select a year',
        min: 1900,
        max: 2100,
        defaultValue: 2024,
        editable: true,
        isSensitive: false
    );

    $year->setValue(2025);

    expect($year->value)->toBe(2025)
        ->and($year->validState)->toBeTrue();
});

test('automatically adds integer validation rule', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    expect($intRange->rules)->toContain('integer');
});

test('automatically adds min validation rule', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 10,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    expect($intRange->rules)->toContain('min:10');
});

test('automatically adds max validation rule', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 50,
        defaultValue: 25,
        editable: true,
        isSensitive: false
    );

    expect($intRange->rules)->toContain('max:50');
});

test('filters out between rules from custom rules', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false,
        rules: ['between:10,20', 'between', 'required']
    );

    // between rules should be filtered out
    expect($intRange->rules)->not->toContain('between')
        ->and($intRange->rules)->not->toContain('between:10,20')
        ->and($intRange->rules)->toContain('required');
});

test('can accept additional custom validation rules', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false,
        rules: ['required']
    );

    expect($intRange->rules)->toContain('required')
        ->and($intRange->rules)->toContain('integer')
        ->and($intRange->rules)->toContain('min:0')
        ->and($intRange->rules)->toContain('max:100');
});

test('casts numeric string to integer', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue('75');

    expect($intRange->value)->toBe(75)
        ->and($intRange->value)->toBeInt();
});

test('handles string with leading/trailing spaces', function () {
    $intRange = new IntRange(
        key: 'test_int_range',
        title: 'Test Int Range',
        description: null,
        min: 0,
        max: 100,
        defaultValue: 50,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(' 42 ');

    expect($intRange->value)->toBe(42);
});

test('can use same value for min and max', function () {
    $intRange = new IntRange(
        key: 'fixed_value',
        title: 'Fixed Value',
        description: null,
        min: 42,
        max: 42,
        defaultValue: 42,
        editable: true,
        isSensitive: false
    );

    expect($intRange->min)->toBe(42)
        ->and($intRange->max)->toBe(42)
        ->and($intRange->value)->toBe(42);
});

test('validation passes when setting to fixed value', function () {
    $intRange = new IntRange(
        key: 'fixed_value',
        title: 'Fixed Value',
        description: null,
        min: 42,
        max: 42,
        defaultValue: 42,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(42);

    expect($intRange->validState)->toBeTrue();
});

test('validation fails for fixed value when set to different value', function () {
    $intRange = new IntRange(
        key: 'fixed_value',
        title: 'Fixed Value',
        description: null,
        min: 42,
        max: 42,
        defaultValue: 42,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(41);

    expect($intRange->validState)->toBeFalse();
});

test('handles large positive integers', function () {
    $intRange = new IntRange(
        key: 'large_int',
        title: 'Large Integer',
        description: null,
        min: 0,
        max: 2147483647, // Max 32-bit integer
        defaultValue: 1000000,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(2147483647);

    expect($intRange->value)->toBe(2147483647)
        ->and($intRange->validState)->toBeTrue();
});

test('handles large negative integers', function () {
    $intRange = new IntRange(
        key: 'large_negative',
        title: 'Large Negative',
        description: null,
        min: -2147483648, // Min 32-bit integer
        max: 0,
        defaultValue: -1000000,
        editable: true,
        isSensitive: false
    );

    $intRange->setValue(-2147483648);

    expect($intRange->value)->toBe(-2147483648)
        ->and($intRange->validState)->toBeTrue();
});

