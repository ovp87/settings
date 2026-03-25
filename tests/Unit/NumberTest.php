<?php

declare(strict_types=1);

use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Number;

test('can be instantiated with required parameters', function () {
    $number = new Number(
        key: 'price',
        title: 'Price',
        description: 'Product price',
        defaultValue: 99.99,
        editable: true,
        isSensitive: false,
    );

    expect($number)->toBeInstanceOf(Number::class)
        ->and($number->key)->toBe('price')
        ->and($number->title)->toBe('Price')
        ->and($number->type)->toBe('number')
        ->and($number->value)->toBe(99.99);
});

test('initializes with null value', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($number->value)->toBeNull()
        ->and($number->validState)->toBeTrue();
});

test('initializes with integer default', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: 42,
        editable: true,
        isSensitive: false,
    );

    expect($number->value)->toBe(42);
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_number',
        'value' => json_encode(123.45),
        'type' => 'number',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $number = new Number(
        key: 'stored_number',
        title: 'Stored',
        description: null,
        defaultValue: 0,
        editable: true,
        isSensitive: false,
    );

    expect($number->value)->toBe(123.45);
});

test('can set a new value', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $number->setValue(50);

    expect($number->value)->toBe(50)
        ->and($number->validState)->toBeTrue();
});

test('casts numeric string to int', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $number->setValue('42');

    expect($number->value)->toBe(42)
        ->and($number->value)->toBeInt();
});

test('casts decimal string to float', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $number->setValue('3.14');

    expect($number->value)->toBe(3.14)
        ->and($number->value)->toBeFloat();
});

test('rejects non-numeric value', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $number->setValue('abc');

    expect($number->validState)->toBeFalse()
        ->and($number->errors)->not->toBeEmpty();
});

test('validates min bound', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        min: 10,
    );

    $number->setValue(5);

    expect($number->validState)->toBeFalse();
});

test('validates max bound', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        max: 100,
    );

    $number->setValue(200);

    expect($number->validState)->toBeFalse();
});

test('accepts value within bounds', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        min: 0,
        max: 100,
    );

    $number->setValue(50);

    expect($number->validState)->toBeTrue();
});

test('throws when min is greater than max', function () {
    expect(fn() => new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        min: 100,
        max: 10,
    ))->toThrow(\InvalidArgumentException::class, 'min cannot be larger than max');
});

test('supports prefix and suffix', function () {
    $number = new Number(
        key: 'price',
        title: 'Price',
        description: null,
        defaultValue: 49.99,
        editable: true,
        isSensitive: false,
        prefix: '$',
        suffix: 'USD',
    );

    expect($number->prefix)->toBe('$')
        ->and($number->suffix)->toBe('USD');
});

test('supports placeholder', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        placeholder: '0.00',
    );

    expect($number->placeholder)->toBe('0.00');
});

test('toUnsafeArray returns correct structure', function () {
    $number = new Number(
        key: 'price',
        title: 'Price',
        description: 'Enter price',
        defaultValue: 9.99,
        editable: true,
        isSensitive: false,
        min: 0,
        max: 1000,
        step: 0.01,
        placeholder: '0.00',
        prefix: '$',
        suffix: 'USD',
    );

    $array = $number->toUnsafeArray();

    expect($array)->toHaveKeys([
        'key', 'title', 'description', 'value', 'type',
        'is_editable', 'is_sensitive', 'errors', 'is_valid',
        'min', 'max', 'step', 'placeholder', 'prefix', 'suffix',
    ])
        ->and($array['type'])->toBe('number')
        ->and($array['min'])->toBe(0.0)
        ->and($array['max'])->toBe(1000.0)
        ->and($array['step'])->toBe(0.01)
        ->and($array['prefix'])->toBe('$')
        ->and($array['suffix'])->toBe('USD');
});

test('toArray redacts value when sensitive', function () {
    $number = new Number(
        key: 'secret_num',
        title: 'Secret',
        description: null,
        defaultValue: 42,
        editable: true,
        isSensitive: true,
    );

    $array = $number->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array)->not->toHaveKey('prefix');
});

test('toUnsafeArray returns full data for sensitive setting', function () {
    $number = new Number(
        key: 'secret_num',
        title: 'Secret',
        description: null,
        defaultValue: 42,
        editable: true,
        isSensitive: true,
        prefix: '$',
    );

    $array = $number->toUnsafeArray();

    expect($array['value'])->toBe(42)
        ->and($array['prefix'])->toBe('$');
});

test('cannot modify a non-editable setting', function () {
    $number = new Number(
        key: 'locked',
        title: 'Locked',
        description: null,
        defaultValue: 10,
        editable: false,
        isSensitive: false,
    );

    expect(fn() => $number->setValue(20))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('can save and reload value', function () {
    $number = new Number(
        key: 'save_number',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $number->setValue(77.5);
    $number->save();

    $reloaded = new Number(
        key: 'save_number',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($reloaded->value)->toBe(77.5);
});

test('accepts custom validation rules', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['required', 'numeric'],
    );

    $number->setValue(null);

    expect($number->validState)->toBeFalse();
});

test('defaults optional properties to null', function () {
    $number = new Number(
        key: 'n',
        title: 'N',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($number->min)->toBeNull()
        ->and($number->max)->toBeNull()
        ->and($number->step)->toBeNull()
        ->and($number->prefix)->toBeNull()
        ->and($number->suffix)->toBeNull()
        ->and($number->placeholder)->toBeNull();
});
