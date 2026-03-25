<?php

declare(strict_types=1);

use Oulaa\Settings\Color;
use Oulaa\Settings\Exceptions\InvalidSettingState;

test('can be instantiated with required parameters', function () {
    $color = new Color(
        key: 'brand_color',
        title: 'Brand Color',
        description: 'Primary brand color',
        defaultValue: '#4f46e5',
        editable: true,
        isSensitive: false,
    );

    expect($color)->toBeInstanceOf(Color::class)
        ->and($color->key)->toBe('brand_color')
        ->and($color->title)->toBe('Brand Color')
        ->and($color->type)->toBe('color')
        ->and($color->value)->toBe('#4f46e5');
});

test('initializes with null value when no default provided', function () {
    $color = new Color(
        key: 'accent',
        title: 'Accent',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($color->value)->toBeNull();
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_color',
        'value' => json_encode('#ff0000'),
        'type' => 'color',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $color = new Color(
        key: 'stored_color',
        title: 'Stored',
        description: null,
        defaultValue: '#000000',
        editable: true,
        isSensitive: false,
    );

    expect($color->value)->toBe('#ff0000');
});

test('validates valid hex color', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $color->setValue('#abcdef');

    expect($color->validState)->toBeTrue()
        ->and($color->errors)->toBeEmpty();
});

test('rejects invalid hex format', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $color->setValue('not-a-color');

    expect($color->validState)->toBeFalse()
        ->and(implode(' ', $color->errors))->toContain('#rrggbb');
});

test('rejects short hex without hash', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $color->setValue('ff0000');

    expect($color->validState)->toBeFalse();
});

test('rejects 3-character shorthand hex', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $color->setValue('#f00');

    expect($color->validState)->toBeFalse();
});

test('accepts hex with alpha when allowAlpha is true', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        allowAlpha: true,
    );

    $color->setValue('#ff000080');

    expect($color->validState)->toBeTrue();
});

test('rejects hex with alpha when allowAlpha is false', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        allowAlpha: false,
    );

    $color->setValue('#ff000080');

    expect($color->validState)->toBeFalse();
});

test('validates against palette', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        palette: ['#ff0000', '#00ff00', '#0000ff'],
    );

    $color->setValue('#ff0000');
    expect($color->validState)->toBeTrue();

    $color->setValue('#ffffff');
    expect($color->validState)->toBeFalse()
        ->and(implode(' ', $color->errors))->toContain('palette');
});

test('accepts palette color with alpha suffix when allowAlpha is true', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        palette: ['#ff0000', '#00ff00'],
        allowAlpha: true,
    );

    $color->setValue('#ff000080');
    expect($color->validState)->toBeTrue();

    $color->setValue('#ffffff80');
    expect($color->validState)->toBeFalse()
        ->and(implode(' ', $color->errors))->toContain('palette');
});

test('palette check is case-insensitive', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        palette: ['#FF0000'],
    );

    $color->setValue('#ff0000');

    expect($color->validState)->toBeTrue();
});

test('null value passes validation', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($color->value)->toBeNull()
        ->and($color->validState)->toBeTrue();
});

test('can save and reload value', function () {
    $color = new Color(
        key: 'save_color',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $color->setValue('#abcdef');
    $color->save();

    $reloaded = new Color(
        key: 'save_color',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($reloaded->value)->toBe('#abcdef');
});

test('toArray returns correct structure', function () {
    $color = new Color(
        key: 'brand',
        title: 'Brand',
        description: 'Pick a color',
        defaultValue: '#4f46e5',
        editable: true,
        isSensitive: false,
        palette: ['#ff0000', '#0000ff'],
        allowAlpha: true,
    );

    $array = $color->toArray();

    expect($array)->toHaveKeys([
        'key', 'title', 'description', 'value', 'type',
        'is_editable', 'is_sensitive', 'errors', 'is_valid',
        'palette', 'allow_alpha',
    ])
        ->and($array['type'])->toBe('color')
        ->and($array['palette'])->toBe(['#ff0000', '#0000ff'])
        ->and($array['allow_alpha'])->toBeTrue();
});

test('toArray redacts value when sensitive', function () {
    $color = new Color(
        key: 'secret_color',
        title: 'Secret',
        description: null,
        defaultValue: '#000000',
        editable: true,
        isSensitive: true,
        palette: ['#000000'],
    );

    $array = $color->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array)->not->toHaveKey('palette')
        ->and($array)->not->toHaveKey('allow_alpha');
});

test('toUnsafeArray returns all data for sensitive setting', function () {
    $color = new Color(
        key: 'secret_color',
        title: 'Secret',
        description: null,
        defaultValue: '#000000',
        editable: true,
        isSensitive: true,
        palette: ['#000000'],
    );

    $array = $color->toUnsafeArray();

    expect($array)->toHaveKey('palette')
        ->and($array)->toHaveKey('allow_alpha')
        ->and($array['is_sensitive'])->toBeTrue();
});

test('cannot modify a non-editable setting', function () {
    $color = new Color(
        key: 'locked',
        title: 'Locked',
        description: null,
        defaultValue: '#000000',
        editable: false,
        isSensitive: false,
    );

    expect(fn() => $color->setValue('#ffffff'))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('defaults palette to null and allowAlpha to false', function () {
    $color = new Color(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($color->palette)->toBeNull()
        ->and($color->allowAlpha)->toBeFalse();
});
