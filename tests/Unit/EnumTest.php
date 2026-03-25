<?php

declare(strict_types=1);

use Oulaa\Settings\Enum;
use Oulaa\Settings\EnumOption;
use Oulaa\Settings\Exceptions\InvalidSettingState;

test('can be instantiated with required parameters', function () {
    $options = [
        new EnumOption('option1', 'Option 1', 'First option'),
        new EnumOption('option2', 'Option 2', 'Second option'),
        new EnumOption('option3', 'Option 3', null),
    ];

    $enum = new Enum(
        key: 'test_enum',
        options: $options,
        title: 'Test Enum',
        description: 'A test enum setting',
        editable: true,
        defaultValue: $options[0],
        isSensitive: false,
        rules: []
    );

    expect($enum)->toBeInstanceOf(Enum::class)
        ->and($enum->key)->toBe('test_enum')
        ->and($enum->title)->toBe('Test Enum')
        ->and($enum->description)->toBe('A test enum setting')
        ->and($enum->editable)->toBeTrue()
        ->and($enum->isSensitive)->toBeFalse()
        ->and($enum->type)->toBe('enum')
        ->and($enum->options)->toHaveCount(3);
});

test('initializes with default value when no stored value exists', function () {
    $option1 = new EnumOption('blue', 'Blue', null);
    $option2 = new EnumOption('red', 'Red', null);

    $enum = new Enum(
        key: 'test_enum',
        options: [$option1, $option2],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: $option1,
        isSensitive: false,
        rules: []
    );

    expect($enum->value)->toBeInstanceOf(EnumOption::class)
        ->and($enum->value->value)->toBe('blue');
});

test('can have null default value', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('option1', 'Option 1', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    expect($enum->value)->toBeNull();
});

test('loads stored value from repository', function () {
    $storedOption = ['value' => 'saved_option', 'title' => 'Saved Option', 'description' => null];

    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_enum',
        'value' => json_encode($storedOption),
        'type' => 'enum',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $enum = new Enum(
        key: 'stored_enum',
        options: [
            new EnumOption('saved_option', 'Saved Option', null),
            new EnumOption('other_option', 'Other Option', null),
        ],
        title: 'Stored Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    expect($enum->value)->toBeInstanceOf(EnumOption::class)
        ->and($enum->value->value)->toBe('saved_option');
});

test('can set value using string option value', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    $enum->setValue('blue');

    expect($enum->value)->toBeInstanceOf(EnumOption::class)
        ->and($enum->value->value)->toBe('blue')
        ->and($enum->value->title)->toBe('Blue');
});

test('can set value using array', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    expect(fn() => $enum->setValue(['value' => 'blue', 'title' => 'Blue', 'description' => null]))
        ->toThrow(InvalidSettingState::class, 'expects a string, EnumOption, or null');
});

test('can set value using EnumOption object', function () {
    $option = new EnumOption('blue', 'Blue', 'Blue color');

    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
            $option,
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    $enum->setValue($option);

    expect($enum->value)->toBe($option);
});

test('can set value to null', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('option1', 'Option 1', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: new EnumOption('option1', 'Option 1', null),
        isSensitive: false,
        rules: []
    );

    $enum->setValue(null);

    expect($enum->value)->toBeNull();
});

test('throws exception when setting invalid string value', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    expect(fn() => $enum->setValue('green'))
        ->toThrow(InvalidSettingState::class, 'is not a valid option for setting');
});

test('throws exception when EnumOption is not in options list', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    expect(fn() => $enum->setValue(new EnumOption('green', 'Green', null)))
        ->toThrow(InvalidSettingState::class, 'is not a valid option for setting');
});

test('throws exception for invalid value type', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    expect(fn() => $enum->setValue(123))
        ->toThrow(InvalidSettingState::class, 'expects a string, EnumOption, or null');
});

test('validates successfully with valid enum value', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    $enum->setValue('blue');

    expect($enum->validState)->toBeTrue()
        ->and($enum->errors)->toBeEmpty();
});

test('supports custom validation rules', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: ['required']
    );

    $enum->setValue(null);

    expect($enum->validState)->toBeFalse()
        ->and($enum->errors)->not->toBeEmpty();
});

test('toArray returns correct structure for non-sensitive setting', function () {
    $options = [
        new EnumOption('red', 'Red', 'Red color'),
        new EnumOption('blue', 'Blue', 'Blue color'),
    ];

    $enum = new Enum(
        key: 'test_enum',
        options: $options,
        title: 'Test Enum',
        description: 'A description',
        editable: true,
        defaultValue: $options[0],
        isSensitive: false,
        rules: []
    );

    $array = $enum->toArray();

    expect($array)->toHaveKeys([
        'key',
        'options',
        'value',
        'title',
        'description',
        'is_editable',
        'errors',
        'is_valid',
        'is_sensitive',
        'type'
    ])
        ->and($array['key'])->toBe('test_enum')
        ->and($array['title'])->toBe('Test Enum')
        ->and($array['description'])->toBe('A description')
        ->and($array['is_editable'])->toBeTrue()
        ->and($array['is_sensitive'])->toBeFalse()
        ->and($array['type'])->toBe('enum')
        ->and($array['options'])->toHaveCount(2);
});

test('toArray redacts value, default_value, and options when sensitive', function () {
    $option = new EnumOption('secret_opt', 'Secret Option', null);

    $enum = new Enum(
        key: 'sensitive_enum',
        options: [$option],
        title: 'Sensitive Enum',
        description: null,
        editable: true,
        defaultValue: $option,
        isSensitive: true,
        rules: []
    );

    $array = $enum->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array['key'])->toBe('sensitive_enum')
        ->and($array)->not->toHaveKey('options');
});

test('toUnsafeArray returns data for sensitive setting', function () {
    $option = new EnumOption('secret', 'Secret', null);

    $enum = new Enum(
        key: 'sensitive_enum',
        options: [$option],
        title: 'Sensitive Enum',
        description: null,
        editable: true,
        defaultValue: $option,
        isSensitive: true,
        rules: []
    );

    $array = $enum->toUnsafeArray();

    expect($array)->toHaveKey('value')
        ->and($array['is_sensitive'])->toBeTrue();
});

test('can save an editable setting', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    $enum->setValue('blue');
    $result = $enum->save();

    expect($result)->toBeInstanceOf(Enum::class);

    // Verify it was saved to database
    $record = \Illuminate\Support\Facades\DB::table('oulaa_settings')
        ->where('key', 'test_enum')
        ->first();

    expect($record)->not->toBeNull();
});

test('cannot modify a non-editable setting', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: false,
        defaultValue: new EnumOption('red', 'Red', null),
        isSensitive: false,
        rules: []
    );

    // Trying to change the value should throw
    expect(fn() => $enum->setValue('blue'))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('non-editable setting can be set to its current value', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: false,
        defaultValue: new EnumOption('red', 'Red', null),
        isSensitive: false,
        rules: []
    );

    // Setting to the same value should work (e.g., form resubmission)
    $result = $enum->setValue('red');

    expect($result)->toBeInstanceOf(Enum::class)
        ->and($enum->value->value)->toBe('red');
});

test('non-editable setting with null value can be set to null', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: false,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    // Setting null to null should work
    $result = $enum->setValue(null);

    expect($result)->toBeInstanceOf(Enum::class)
        ->and($enum->value)->toBeNull();
});

test('cannot save setting with validation errors', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: ['required']
    );

    $enum->setValue(null); // Required but null

    expect(fn() => $enum->save())
        ->toThrow(InvalidSettingState::class);
});

test('setValue returns self for method chaining', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    $result = $enum->setValue('red');

    expect($result)->toBe($enum);
});

test('handles null description', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    expect($enum->description)->toBeNull();
});

test('updates validation state when value changes', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: new EnumOption('red', 'Red', null),
        isSensitive: false,
        rules: []
    );

    expect($enum->validState)->toBeTrue();

    $enum->setValue('blue');

    expect($enum->validState)->toBeTrue()
        ->and($enum->errors)->toBeEmpty();
});

test('can save and reload value', function () {
    $enum = new Enum(
        key: 'test_persist',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Persistence',
        description: null,
        editable: true,
        defaultValue: new EnumOption('red', 'Red', null),
        isSensitive: false,
        rules: []
    );

    $enum->setValue('blue');
    $enum->save();

    // Create a new instance with the same key
    $reloaded = new Enum(
        key: 'test_persist',
        options: [
            new EnumOption('red', 'Red', null),
            new EnumOption('blue', 'Blue', null),
        ],
        title: 'Test Persistence',
        description: null,
        editable: true,
        defaultValue: new EnumOption('red', 'Red', null),
        isSensitive: false,
        rules: []
    );

    expect($reloaded->value)->toBeInstanceOf(EnumOption::class)
        ->and($reloaded->value->value)->toBe('blue');
});

test('persist stores only the scalar value string, not the full EnumOption', function () {
    $enum = new Enum(
        key: 'persist_scalar_test',
        options: [
            new EnumOption('red', 'Red', 'The color red'),
            new EnumOption('blue', 'Blue', 'The color blue'),
        ],
        title: 'Persist Test',
        description: null,
        editable: true,
        defaultValue: new EnumOption('red', 'Red', 'The color red'),
        isSensitive: false,
        rules: []
    );

    $enum->setValue('blue');
    $enum->save();

    $record = \Illuminate\Support\Facades\DB::table('oulaa_settings')
        ->where('key', 'persist_scalar_test')
        ->first();

    // The stored value should be the JSON-encoded string "blue", not the full object
    expect($record)->not->toBeNull()
        ->and($record->value)->toBe(json_encode('blue'));

    // Verify it does NOT contain title/description metadata
    expect($record->value)->not->toContain('The color blue')
        ->and($record->value)->not->toContain('Blue');
});

test('EnumOption structure and serialization', function () {
    // Test with all properties
    $option = new EnumOption('red', 'Red Color', 'The color red');

    expect($option->value)->toBe('red')
        ->and($option->title)->toBe('Red Color')
        ->and($option->description)->toBe('The color red');

    $array = $option->toArray();
    expect($array)->toHaveKeys(['value', 'title', 'description'])
        ->and($array['value'])->toBe('red')
        ->and($array['title'])->toBe('Red Color')
        ->and($array['description'])->toBe('The color red');

    // Test with null description
    $optionNull = new EnumOption('blue', 'Blue', null);
    expect($optionNull->description)->toBeNull();
});

test('can handle color picker enum', function () {
    $enum = new Enum(
        key: 'theme_color',
        options: [
            new EnumOption('red', 'Red', '#FF0000'),
            new EnumOption('green', 'Green', '#00FF00'),
            new EnumOption('blue', 'Blue', '#0000FF'),
        ],
        title: 'Theme Color',
        description: 'Main theme color',
        editable: true,
        defaultValue: new EnumOption('blue', 'Blue', '#0000FF'),
        isSensitive: false,
        rules: []
    );

    $enum->setValue('red');

    expect($enum->value->value)->toBe('red')
        ->and($enum->value->description)->toBe('#FF0000');
});


test('handles many options efficiently', function () {
    $options = [];
    for ($i = 1; $i <= 50; $i++) {
        $options[] = new EnumOption("option$i", "Option $i", "Description $i");
    }

    $enum = new Enum(
        key: 'large_enum',
        options: $options,
        title: 'Large Enum',
        description: null,
        editable: true,
        defaultValue: $options[0],
        isSensitive: false,
        rules: []
    );

    $enum->setValue('option25');

    expect($enum->value->value)->toBe('option25')
        ->and($enum->options)->toHaveCount(50);
});

test('setting to same value is idempotent across formats', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('red', 'Red', null),
        ],
        title: 'Test Enum',
        description: null,
        editable: true,
        defaultValue: new EnumOption('red', 'Red', null),
        isSensitive: false,
        rules: []
    );

    // Both accepted formats should be idempotent
    $result1 = $enum->setValue('red'); // String
    $result2 = $enum->setValue(new EnumOption('red', 'Red', null)); // EnumOption

    expect($result1)->toBe($enum)
        ->and($result2)->toBe($enum)
        ->and($enum->value->value)->toBe('red');
});


test('handles numeric string option values', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('1', 'One', null),
            new EnumOption('2', 'Two', null),
            new EnumOption('10', 'Ten', null),
        ],
        title: 'Numeric Options',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    $enum->setValue('10');

    expect($enum->value->value)->toBe('10')
        ->and($enum->value->title)->toBe('Ten');
});

test('correctly matches option values with special characters', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [
            new EnumOption('option', 'Option', null),
            new EnumOption('option1', 'Option 1', null),
            new EnumOption('option-with-dash', 'Option with Dash', null),
            new EnumOption('option_with_underscore', 'Option with Underscore', null),
            new EnumOption('option.with.dots', 'Option with Dots', null),
        ],
        title: 'Various Options',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    // Test exact matching (option vs option1)
    $enum->setValue('option1');
    expect($enum->value->value)->toBe('option1');

    // Test special characters
    $enum->setValue('option.with.dots');

    expect($enum->value->value)->toBe('option.with.dots');
});

test('empty options array is allowed', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [],
        title: 'Empty Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    expect($enum->options)->toBeEmpty();
});

test('setting value with empty options fails', function () {
    $enum = new Enum(
        key: 'test_enum',
        options: [],
        title: 'Empty Enum',
        description: null,
        editable: true,
        defaultValue: null,
        isSensitive: false,
        rules: []
    );

    expect(fn() => $enum->setValue('any'))
        ->toThrow(InvalidSettingState::class);
});

