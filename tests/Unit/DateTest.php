<?php

declare(strict_types=1);

use Oulaa\Settings\Date;
use Oulaa\Settings\Exceptions\InvalidSettingState;

test('can be instantiated as date', function () {
    $date = new Date(
        key: 'launch_date',
        title: 'Launch Date',
        description: 'When to launch',
        defaultValue: '2026-01-15',
        editable: true,
        isSensitive: false,
    );

    expect($date)->toBeInstanceOf(Date::class)
        ->and($date->key)->toBe('launch_date')
        ->and($date->type)->toBe('date')
        ->and($date->value)->toBe('2026-01-15')
        ->and($date->includeTime)->toBeFalse();
});

test('can be instantiated as datetime', function () {
    $date = new Date(
        key: 'event_start',
        title: 'Event Start',
        description: null,
        defaultValue: '2026-03-24T14:00',
        editable: true,
        isSensitive: false,
        includeTime: true,
    );

    expect($date->includeTime)->toBeTrue()
        ->and($date->value)->toBe('2026-03-24T14:00');
});

test('initializes with null value', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($date->value)->toBeNull()
        ->and($date->validState)->toBeTrue();
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_date',
        'value' => json_encode('2025-12-25'),
        'type' => 'date',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $date = new Date(
        key: 'stored_date',
        title: 'Stored',
        description: null,
        defaultValue: '2026-01-01',
        editable: true,
        isSensitive: false,
    );

    expect($date->value)->toBe('2025-12-25');
});

test('validates correct date format', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $date->setValue('2026-06-15');

    expect($date->validState)->toBeTrue();
});

test('validates correct datetime format', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        includeTime: true,
    );

    $date->setValue('2026-06-15T09:30');

    expect($date->validState)->toBeTrue();
});

test('rejects invalid date format', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $date->setValue('not-a-date');

    expect($date->validState)->toBeFalse()
        ->and(implode(' ', $date->errors))->toContain('YYYY-MM-DD');
});

test('rejects datetime value when includeTime is false', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        includeTime: false,
    );

    $date->setValue('2026-06-15T09:30');

    expect($date->validState)->toBeFalse();
});

test('rejects date-only value when includeTime is true', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        includeTime: true,
    );

    $date->setValue('2026-06-15');

    expect($date->validState)->toBeFalse()
        ->and(implode(' ', $date->errors))->toContain('YYYY-MM-DDTHH:MM');
});

test('validates min bound for date', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        min: '2026-01-01',
    );

    $date->setValue('2025-12-31');

    expect($date->validState)->toBeFalse()
        ->and(implode(' ', $date->errors))->toContain('on or after');
});

test('validates max bound for date', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        max: '2026-12-31',
    );

    $date->setValue('2027-01-01');

    expect($date->validState)->toBeFalse()
        ->and(implode(' ', $date->errors))->toContain('on or before');
});

test('accepts date within bounds', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        min: '2026-01-01',
        max: '2026-12-31',
    );

    $date->setValue('2026-06-15');

    expect($date->validState)->toBeTrue();
});

test('validates min/max for datetime', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        includeTime: true,
        min: '2026-03-24T08:00',
        max: '2026-03-24T18:00',
    );

    $date->setValue('2026-03-24T07:00');
    expect($date->validState)->toBeFalse();

    $date->setValue('2026-03-24T12:00');
    expect($date->validState)->toBeTrue();
});

test('toUnsafeArray returns correct structure', function () {
    $date = new Date(
        key: 'launch',
        title: 'Launch',
        description: 'Launch date',
        defaultValue: '2026-01-01',
        editable: true,
        isSensitive: false,
        includeTime: true,
        min: '2025-01-01',
        max: '2027-12-31',
        placeholder: 'Pick a date',
    );

    $array = $date->toUnsafeArray();

    expect($array)->toHaveKeys([
        'key', 'title', 'description', 'value', 'type',
        'is_editable', 'is_sensitive', 'errors', 'is_valid',
        'include_time', 'min', 'max', 'placeholder',
    ])
        ->and($array['type'])->toBe('date')
        ->and($array['include_time'])->toBeTrue()
        ->and($array['min'])->toBe('2025-01-01')
        ->and($array['max'])->toBe('2027-12-31');
});

test('toArray redacts value when sensitive', function () {
    $date = new Date(
        key: 'secret_date',
        title: 'Secret',
        description: null,
        defaultValue: '2026-01-01',
        editable: true,
        isSensitive: true,
    );

    $array = $date->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array)->not->toHaveKey('include_time');
});

test('toUnsafeArray returns full data for sensitive setting', function () {
    $date = new Date(
        key: 'secret_date',
        title: 'Secret',
        description: null,
        defaultValue: '2026-01-01',
        editable: true,
        isSensitive: true,
    );

    $array = $date->toUnsafeArray();

    expect($array['value'])->toBe('2026-01-01')
        ->and($array)->toHaveKey('include_time');
});

test('cannot modify a non-editable setting', function () {
    $date = new Date(
        key: 'locked',
        title: 'Locked',
        description: null,
        defaultValue: '2026-01-01',
        editable: false,
        isSensitive: false,
    );

    expect(fn() => $date->setValue('2026-06-01'))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('can save and reload value', function () {
    $date = new Date(
        key: 'save_date',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $date->setValue('2026-09-01');
    $date->save();

    $reloaded = new Date(
        key: 'save_date',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($reloaded->value)->toBe('2026-09-01');
});

test('rejects impossible date like Feb 30', function () {
    $date = new Date(
        key: 'd',
        title: 'D',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $date->setValue('2026-02-30');

    expect($date->validState)->toBeFalse();
});
