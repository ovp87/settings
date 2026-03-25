<?php

declare(strict_types=1);

use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\FloatRange;

test('can be instantiated with required parameters', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: 'A test float range setting',
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    expect($floatRange)->toBeInstanceOf(FloatRange::class)
        ->and($floatRange->key)->toBe('test_float_range')
        ->and($floatRange->title)->toBe('Test Float Range')
        ->and($floatRange->description)->toBe('A test float range setting')
        ->and($floatRange->min)->toBe(0.0)
        ->and($floatRange->max)->toBe(100.0)
        ->and($floatRange->editable)->toBeTrue()
        ->and($floatRange->isSensitive)->toBeFalse()
        ->and($floatRange->type)->toBe('float_range');
});

test('initializes with default value when no stored value exists', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 1.0,
        max: 10.0,
        defaultValue: 5.5,
        editable: true,
        isSensitive: false
    );

    expect($floatRange->value)->toBe(5.5);
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_float_range',
        'value' => json_encode(7.25),
        'type' => 'float_range',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $floatRange = new FloatRange(
        key: 'stored_float_range',
        title: 'Stored Float Range',
        description: null,
        min: 0.0,
        max: 10.0,
        defaultValue: 5.0,
        editable: true,
        isSensitive: false
    );

    expect($floatRange->value)->toBe(7.25);
});

test('can set a float value', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(75.5);

    expect($floatRange->value)->toBe(75.5);
});

test('automatically casts string to float', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue('42.5');

    expect($floatRange->value)->toBe(42.5)
        ->and($floatRange->value)->toBeFloat();
});

test('validates value is within min and max', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 10.0,
        max: 20.0,
        defaultValue: 15.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(15.5);

    expect($floatRange->validState)->toBeTrue()
        ->and($floatRange->errors)->toBeEmpty();
});

test('validation fails when value is below minimum', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 10.0,
        max: 20.0,
        defaultValue: 15.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(5.5);

    expect($floatRange->validState)->toBeFalse()
        ->and($floatRange->errors)->not->toBeEmpty();
});

test('validation fails when value is above maximum', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 10.0,
        max: 20.0,
        defaultValue: 15.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(25.5);

    expect($floatRange->validState)->toBeFalse()
        ->and($floatRange->errors)->not->toBeEmpty();
});

test('value at minimum boundary is valid', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 10.0,
        max: 20.0,
        defaultValue: 15.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(10.0);

    expect($floatRange->validState)->toBeTrue()
        ->and($floatRange->value)->toBe(10.0);
});

test('value at maximum boundary is valid', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 10.0,
        max: 20.0,
        defaultValue: 15.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(20.0);

    expect($floatRange->validState)->toBeTrue()
        ->and($floatRange->value)->toBe(20.0);
});

test('throws exception when min is greater than max', function () {
    expect(fn() => new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 100.0,
        max: 10.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    ))->toThrow(InvalidArgumentException::class, 'min can not be larger than max');
});

test('can use negative values', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: -50.0,
        max: 50.0,
        defaultValue: 0.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(-25.5);

    expect($floatRange->value)->toBe(-25.5)
        ->and($floatRange->validState)->toBeTrue();
});

test('can use zero as value', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: -10.0,
        max: 10.0,
        defaultValue: 0.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(0.0);

    expect($floatRange->value)->toBe(0.0)
        ->and($floatRange->validState)->toBeTrue();
});

test('has default step of 0.01', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 1.0,
        defaultValue: 0.5,
        editable: true,
        isSensitive: false
    );

    expect($floatRange->step)->toBe(0.01);
});

test('can specify custom step', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 10.0,
        defaultValue: 5.0,
        editable: true,
        isSensitive: false,
        step: 0.5
    );

    expect($floatRange->step)->toBe(0.5);
});

test('validates step increments from minimum', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 10.0,
        defaultValue: 0.0,
        editable: true,
        isSensitive: false,
        step: 0.5
    );

    // Valid: 0.0, 0.5, 1.0, 1.5, 2.0, etc.
    $floatRange->setValue(2.5);

    expect($floatRange->validState)->toBeTrue();
});

test('validation fails when value does not match step increment', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 10.0,
        defaultValue: 0.0,
        editable: true,
        isSensitive: false,
        step: 0.5
    );

    // Invalid: not a multiple of 0.5 from min (0.0)
    $floatRange->setValue(2.3);

    expect($floatRange->validState)->toBeFalse()
        ->and($floatRange->errors)->not->toBeEmpty();
});

test('step validation works with non-zero minimum', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 1.0,
        max: 10.0,
        defaultValue: 1.0,
        editable: true,
        isSensitive: false,
        step: 0.5
    );

    // Valid from min: 1.0, 1.5, 2.0, 2.5, etc.
    $floatRange->setValue(3.5);

    expect($floatRange->validState)->toBeTrue();
});

test('supports min and max labels for UI', function () {
    $floatRange = new FloatRange(
        key: 'volume',
        title: 'Volume',
        description: null,
        min: 0.0,
        max: 1.0,
        defaultValue: 0.5,
        editable: true,
        isSensitive: false,
        minLabel: 'Silent',
        maxLabel: 'Loud'
    );

    expect($floatRange->minLabel)->toBe('Silent')
        ->and($floatRange->maxLabel)->toBe('Loud');
});

test('min and max labels can be null', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false,
        minLabel: null,
        maxLabel: null
    );

    expect($floatRange->minLabel)->toBeNull()
        ->and($floatRange->maxLabel)->toBeNull();
});

test('toArray returns correct structure for non-sensitive setting', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: 'A description',
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false,
        step: 0.1,
        minLabel: 'Min',
        maxLabel: 'Max'
    );

    $array = $floatRange->toArray();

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
        'step',
        'min_label',
        'max_label'
    ])
        ->and($array['key'])->toBe('test_float_range')
        ->and($array['title'])->toBe('Test Float Range')
        ->and($array['description'])->toBe('A description')
        ->and($array['value'])->toBe(50.0)
        ->and($array['is_editable'])->toBeTrue()
        ->and($array['is_sensitive'])->toBeFalse()
        ->and($array['type'])->toBe('float_range')
        ->and($array['min'])->toBe(0.0)
        ->and($array['max'])->toBe(100.0)
        ->and($array['step'])->toBe(0.1)
        ->and($array['min_label'])->toBe('Min')
        ->and($array['max_label'])->toBe('Max');
});

test('toArray redacts value, default_value, and type-specific keys when sensitive', function () {
    $floatRange = new FloatRange(
        key: 'sensitive_value',
        title: 'Sensitive Value',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: true
    );

    $array = $floatRange->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array['key'])->toBe('sensitive_value')
        ->and($array)->not->toHaveKey('min')
        ->and($array)->not->toHaveKey('max')
        ->and($array)->not->toHaveKey('step');
});

test('toUnsafeArray returns data for sensitive setting', function () {
    $floatRange = new FloatRange(
        key: 'sensitive_value',
        title: 'Sensitive Value',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 75.5,
        editable: true,
        isSensitive: true
    );

    $array = $floatRange->toUnsafeArray();

    expect($array)->toHaveKey('value')
        ->and($array['value'])->toBe(75.5)
        ->and($array['is_sensitive'])->toBeTrue();
});

test('can save an editable setting', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(75.25);
    $result = $floatRange->save();

    expect($result)->toBeInstanceOf(FloatRange::class);

    // Verify it was saved to database
    $record = \Illuminate\Support\Facades\DB::table('oulaa_settings')
        ->where('key', 'test_float_range')
        ->first();

    expect($record)->not->toBeNull()
        ->and(json_decode($record->value))->toBe(75.25);
});

test('cannot modify a non-editable setting', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: false,
        isSensitive: false
    );

    // Trying to change the value should throw
    expect(fn() => $floatRange->setValue(75.5))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('non-editable setting can be set to its current value', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: false,
        isSensitive: false
    );

    // Setting to the same value should work (e.g., form resubmission)
    $result = $floatRange->setValue(50.0);

    expect($result)->toBeInstanceOf(FloatRange::class)
        ->and($floatRange->value)->toBe(50.0);
});

test('cannot save setting with validation errors', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 10.0,
        max: 20.0,
        defaultValue: 15.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(25.5); // Out of range

    expect(fn() => $floatRange->save())
        ->toThrow(\Oulaa\Settings\Exceptions\InvalidSettingState::class);
});

test('setValue returns self for method chaining', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    $result = $floatRange->setValue(75.5);

    expect($result)->toBe($floatRange);
});

test('handles null description', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    expect($floatRange->description)->toBeNull();
});

test('preserves float type for value', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(42.75);

    expect($floatRange->value)->toBe(42.75)
        ->and($floatRange->value)->toBeFloat();
});

test('updates validation state when value changes', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    expect($floatRange->validState)->toBeTrue();

    $floatRange->setValue(75.5);

    expect($floatRange->validState)->toBeTrue()
        ->and($floatRange->errors)->toBeEmpty();
});

test('can save and reload value', function () {
    $floatRange = new FloatRange(
        key: 'test_persist',
        title: 'Test Persistence',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(88.88);
    $floatRange->save();

    // Create a new instance with the same key
    $reloaded = new FloatRange(
        key: 'test_persist',
        title: 'Test Persistence',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    expect($reloaded->value)->toBe(88.88);
});

test('can handle temperature range', function () {
    $temperature = new FloatRange(
        key: 'temperature',
        title: 'Temperature',
        description: 'Temperature in Celsius',
        min: -50.0,
        max: 50.0,
        defaultValue: 20.0,
        editable: true,
        isSensitive: false,
        step: 0.5,
        minLabel: 'Freezing',
        maxLabel: 'Hot'
    );

    $temperature->setValue(22.5);

    expect($temperature->value)->toBe(22.5)
        ->and($temperature->validState)->toBeTrue();
});

test('can handle percentage with decimals', function () {
    $percentage = new FloatRange(
        key: 'percentage',
        title: 'Percentage',
        description: 'A percentage value with decimals',
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false,
        step: 0.1,
        minLabel: '0%',
        maxLabel: '100%'
    );

    $percentage->setValue(75.5);

    expect($percentage->value)->toBe(75.5)
        ->and($percentage->validState)->toBeTrue();
});

test('can handle opacity range', function () {
    $opacity = new FloatRange(
        key: 'opacity',
        title: 'Opacity',
        description: 'Opacity level',
        min: 0.0,
        max: 1.0,
        defaultValue: 1.0,
        editable: true,
        isSensitive: false,
        step: 0.01,
        minLabel: 'Transparent',
        maxLabel: 'Opaque'
    );

    $opacity->setValue(0.75);

    expect($opacity->value)->toBe(0.75)
        ->and($opacity->validState)->toBeTrue();
});

test('automatically adds numeric validation rule', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    expect($floatRange->rules)->toContain('numeric');
});

test('automatically adds min validation rule', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 10.5,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    expect($floatRange->rules)->toContain('min:10.5');
});

test('automatically adds max validation rule', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 50.5,
        defaultValue: 25.0,
        editable: true,
        isSensitive: false
    );

    expect($floatRange->rules)->toContain('max:50.5');
});

test('filters out conflicting rules from custom rules', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false,
        rules: ['numeric', 'integer', 'min:20', 'max:80', 'between:10,90', 'step:0.5', 'required']
    );

    // Conflicting rules should be filtered out
    expect($floatRange->rules)->not->toContain('integer')
        ->and($floatRange->rules)->not->toContain('min:20')
        ->and($floatRange->rules)->not->toContain('max:80')
        ->and($floatRange->rules)->not->toContain('between:10,90')
        ->and($floatRange->rules)->not->toContain('step:0.5')
        ->and($floatRange->rules)->toContain('required');
});

test('can accept additional custom validation rules', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false,
        rules: ['required']
    );

    expect($floatRange->rules)->toContain('required')
        ->and($floatRange->rules)->toContain('numeric')
        ->and($floatRange->rules)->toContain('min:0')
        ->and($floatRange->rules)->toContain('max:100');
});

test('casts numeric string to float', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue('75.75');

    expect($floatRange->value)->toBe(75.75)
        ->and($floatRange->value)->toBeFloat();
});

test('handles string with leading/trailing spaces', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(' 42.5 ');

    expect($floatRange->value)->toBe(42.5);
});

test('handles very small decimal values', function () {
    $floatRange = new FloatRange(
        key: 'precision',
        title: 'Precision Value',
        description: null,
        min: 0.0,
        max: 1.0,
        defaultValue: 0.5,
        editable: true,
        isSensitive: false,
        step: 0.001
    );

    $floatRange->setValue(0.123);

    expect($floatRange->value)->toBe(0.123)
        ->and($floatRange->validState)->toBeTrue();
});

test('handles large decimal values', function () {
    $floatRange = new FloatRange(
        key: 'large_value',
        title: 'Large Value',
        description: null,
        min: 0.0,
        max: 1000000.0,
        defaultValue: 500000.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(999999.99);

    expect($floatRange->value)->toBe(999999.99)
        ->and($floatRange->validState)->toBeTrue();
});

test('can use same value for min and max', function () {
    $floatRange = new FloatRange(
        key: 'fixed_value',
        title: 'Fixed Value',
        description: null,
        min: 42.5,
        max: 42.5,
        defaultValue: 42.5,
        editable: true,
        isSensitive: false
    );

    expect($floatRange->min)->toBe(42.5)
        ->and($floatRange->max)->toBe(42.5)
        ->and($floatRange->value)->toBe(42.5);
});

test('validation passes when setting to fixed value', function () {
    $floatRange = new FloatRange(
        key: 'fixed_value',
        title: 'Fixed Value',
        description: null,
        min: 42.5,
        max: 42.5,
        defaultValue: 42.5,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(42.5);

    expect($floatRange->validState)->toBeTrue();
});

test('validation fails for fixed value when set to different value', function () {
    $floatRange = new FloatRange(
        key: 'fixed_value',
        title: 'Fixed Value',
        description: null,
        min: 42.5,
        max: 42.5,
        defaultValue: 42.5,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(42.6);

    expect($floatRange->validState)->toBeFalse();
});

test('step validation with step of 1.0', function () {
    $floatRange = new FloatRange(
        key: 'whole_numbers',
        title: 'Whole Numbers',
        description: null,
        min: 0.0,
        max: 10.0,
        defaultValue: 5.0,
        editable: true,
        isSensitive: false,
        step: 1.0
    );

    $floatRange->setValue(7.0);

    expect($floatRange->validState)->toBeTrue();

    $floatRange->setValue(7.5);

    expect($floatRange->validState)->toBeFalse();
});

test('step validation with step of 0.25', function () {
    $floatRange = new FloatRange(
        key: 'quarters',
        title: 'Quarter Increments',
        description: null,
        min: 0.0,
        max: 10.0,
        defaultValue: 0.0,
        editable: true,
        isSensitive: false,
        step: 0.25
    );

    $floatRange->setValue(5.75);

    expect($floatRange->validState)->toBeTrue();

    $floatRange->setValue(5.76);

    expect($floatRange->validState)->toBeFalse();
});

test('handles integer values as floats', function () {
    $floatRange = new FloatRange(
        key: 'test_float_range',
        title: 'Test Float Range',
        description: null,
        min: 0.0,
        max: 100.0,
        defaultValue: 50.0,
        editable: true,
        isSensitive: false
    );

    $floatRange->setValue(75); // Integer input

    expect($floatRange->value)->toBe(75.0)
        ->and($floatRange->value)->toBeFloat();
});

