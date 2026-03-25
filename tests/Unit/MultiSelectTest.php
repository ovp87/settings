<?php

declare(strict_types=1);

use Oulaa\Settings\EnumOption;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\MultiSelect;

function makeOptions(): array
{
    return [
        new EnumOption('email', 'Email', 'Notify via email'),
        new EnumOption('sms', 'SMS', 'Notify via text'),
        new EnumOption('push', 'Push', 'Notify via push notification'),
        new EnumOption('slack', 'Slack', 'Notify via Slack'),
    ];
}

test('can be instantiated with required parameters', function () {
    $ms = new MultiSelect(
        key: 'channels',
        title: 'Notification Channels',
        description: 'How to notify',
        defaultValue: ['email'],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
    );

    expect($ms)->toBeInstanceOf(MultiSelect::class)
        ->and($ms->key)->toBe('channels')
        ->and($ms->type)->toBe('multi_select')
        ->and($ms->value)->toBe(['email']);
});

test('initializes with empty default', function () {
    $ms = new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
    );

    expect($ms->value)->toBe([]);
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_multi',
        'value' => json_encode(['sms', 'push']),
        'type' => 'multi_select',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $ms = new MultiSelect(
        key: 'stored_multi',
        title: 'Stored',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
    );

    expect($ms->value)->toBe(['sms', 'push']);
});

test('filters out invalid stored values', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stale_multi',
        'value' => json_encode(['email', 'carrier_pigeon']),
        'type' => 'multi_select',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $ms = new MultiSelect(
        key: 'stale_multi',
        title: 'Stale',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
    );

    expect($ms->value)->toBe(['email']);
});

test('can set new values', function () {
    $ms = new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
    );

    $ms->setValue(['sms', 'slack']);

    expect($ms->value)->toBe(['sms', 'slack'])
        ->and($ms->validState)->toBeTrue();
});

test('rejects invalid option values', function () {
    $ms = new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
    );

    $ms->setValue(['email', 'carrier_pigeon']);

    expect($ms->validState)->toBeFalse()
        ->and(implode(' ', $ms->errors))->toContain('carrier_pigeon');
});

test('validates minSelections', function () {
    $ms = new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
        minSelections: 2,
    );

    $ms->setValue(['email']);

    expect($ms->validState)->toBeFalse()
        ->and(implode(' ', $ms->errors))->toContain('At least 2');
});

test('validates maxSelections', function () {
    $ms = new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
        maxSelections: 2,
    );

    $ms->setValue(['email', 'sms', 'push']);

    expect($ms->validState)->toBeFalse()
        ->and(implode(' ', $ms->errors))->toContain('At most 2');
});

test('accepts selection within bounds', function () {
    $ms = new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
        minSelections: 1,
        maxSelections: 3,
    );

    $ms->setValue(['email', 'sms']);

    expect($ms->validState)->toBeTrue();
});

test('throws on duplicate option values', function () {
    expect(fn() => new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: [
            new EnumOption('a', 'A', null),
            new EnumOption('a', 'A duplicate', null),
        ],
    ))->toThrow(\InvalidArgumentException::class, 'Duplicate');
});

test('throws when minSelections > maxSelections', function () {
    expect(fn() => new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
        minSelections: 5,
        maxSelections: 2,
    ))->toThrow(\InvalidArgumentException::class, 'minSelections');
});

test('throws on non-array setValue', function () {
    $ms = new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
    );

    expect(fn() => $ms->setValue('email'))
        ->toThrow(InvalidSettingState::class, 'expects an array');
});

test('cannot modify a non-editable setting', function () {
    $ms = new MultiSelect(
        key: 'locked',
        title: 'Locked',
        description: null,
        defaultValue: ['email'],
        editable: false,
        isSensitive: false,
        options: makeOptions(),
    );

    expect(fn() => $ms->setValue(['sms']))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('toUnsafeArray returns correct structure', function () {
    $ms = new MultiSelect(
        key: 'channels',
        title: 'Channels',
        description: 'Pick channels',
        defaultValue: ['email'],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
        minSelections: 1,
        maxSelections: 3,
    );

    $array = $ms->toUnsafeArray();

    expect($array)->toHaveKeys([
        'key', 'title', 'description', 'value', 'type',
        'is_editable', 'is_sensitive', 'errors', 'is_valid',
        'options', 'min_selections', 'max_selections',
    ])
        ->and($array['type'])->toBe('multi_select')
        ->and($array['value'])->toBe(['email'])
        ->and($array['options'])->toHaveCount(4)
        ->and($array['min_selections'])->toBe(1)
        ->and($array['max_selections'])->toBe(3);
});

test('toArray redacts value when sensitive', function () {
    $ms = new MultiSelect(
        key: 'secret_ch',
        title: 'Secret',
        description: null,
        defaultValue: ['email'],
        editable: true,
        isSensitive: true,
        options: makeOptions(),
    );

    $array = $ms->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array)->not->toHaveKey('options');
});

test('toUnsafeArray returns full data for sensitive setting', function () {
    $ms = new MultiSelect(
        key: 'secret_ch',
        title: 'Secret',
        description: null,
        defaultValue: ['email'],
        editable: true,
        isSensitive: true,
        options: makeOptions(),
    );

    $array = $ms->toUnsafeArray();

    expect($array['value'])->toBe(['email'])
        ->and($array)->toHaveKey('options');
});

test('can save and reload value', function () {
    $ms = new MultiSelect(
        key: 'save_multi',
        title: 'S',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
    );

    $ms->setValue(['push', 'slack']);
    $ms->save();

    $reloaded = new MultiSelect(
        key: 'save_multi',
        title: 'S',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
    );

    expect($reloaded->value)->toBe(['push', 'slack']);
});

test('empty array is valid when no minSelections', function () {
    $ms = new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: [],
        editable: true,
        isSensitive: false,
        options: makeOptions(),
    );

    expect($ms->value)->toBe([])
        ->and($ms->validState)->toBeTrue();
});

test('setting same value is a no-op', function () {
    $ms = new MultiSelect(
        key: 'ch',
        title: 'Ch',
        description: null,
        defaultValue: ['email'],
        editable: false,
        isSensitive: false,
        options: makeOptions(),
    );

    // Same value should not throw even if non-editable
    $result = $ms->setValue(['email']);

    expect($result)->toBeInstanceOf(MultiSelect::class)
        ->and($ms->value)->toBe(['email']);
});
