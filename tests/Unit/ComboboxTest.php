<?php

declare(strict_types=1);

use Oulaa\Settings\Combobox;
use Oulaa\Settings\EnumOption;
use Oulaa\Settings\Exceptions\InvalidSettingState;

function comboboxOptions(): array
{
    return [
        new EnumOption('no', 'Norway', 'Northern Europe'),
        new EnumOption('se', 'Sweden', 'Northern Europe'),
        new EnumOption('dk', 'Denmark', 'Northern Europe'),
        new EnumOption('fi', 'Finland', 'Northern Europe'),
        new EnumOption('us', 'United States', 'North America'),
    ];
}

test('can be instantiated with static options', function () {
    $cb = new Combobox(
        key: 'country',
        title: 'Country',
        description: 'Select your country',
        defaultValue: null,
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    expect($cb)->toBeInstanceOf(Combobox::class)
        ->and($cb->key)->toBe('country')
        ->and($cb->type)->toBe('combobox')
        ->and($cb->value)->toBeNull();
});

test('can be instantiated with no options', function () {
    $cb = new Combobox(
        key: 'tz',
        title: 'Timezone',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($cb->options)->toBe([]);
});

test('initializes with default value', function () {
    $cb = new Combobox(
        key: 'country',
        title: 'Country',
        description: null,
        defaultValue: new EnumOption('no', 'Norway', 'Northern Europe'),
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    expect($cb->value)->toBeInstanceOf(EnumOption::class)
        ->and($cb->value->value)->toBe('no');
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_combo',
        'value' => json_encode('se'),
        'type' => 'combobox',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $cb = new Combobox(
        key: 'stored_combo',
        title: 'Stored',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    expect($cb->value->value)->toBe('se');
});

test('loads stored value not in static options gracefully', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'dynamic_combo',
        'value' => json_encode('xx'),
        'type' => 'combobox',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // No static options — value is reconstructed from stored string
    $cb = new Combobox(
        key: 'dynamic_combo',
        title: 'Dynamic',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($cb->value->value)->toBe('xx')
        ->and($cb->value->title)->toBe('xx');
});

test('can set value by string (static options)', function () {
    $cb = new Combobox(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    $cb->setValue('dk');

    expect($cb->value->value)->toBe('dk')
        ->and($cb->value->title)->toBe('Denmark');
});

test('can set value by EnumOption', function () {
    $cb = new Combobox(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    $cb->setValue(new EnumOption('fi', 'Finland', null));

    expect($cb->value->value)->toBe('fi');
});

test('can set value to null', function () {
    $cb = new Combobox(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: new EnumOption('no', 'Norway', null),
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    $cb->setValue(null);

    expect($cb->value)->toBeNull();
});

test('rejects invalid option value without search handler', function () {
    $cb = new Combobox(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    expect(fn() => $cb->setValue('xx'))
        ->toThrow(InvalidSettingState::class, 'not a valid option');
});

test('accepts dynamic value with search handler', function () {
    $cb = new Combobox(
        key: 'tz',
        title: 'Timezone',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $cb->onSearch(function (string $query, string $key) {
        return [new EnumOption('Europe/Oslo', 'Europe/Oslo', 'CET')];
    }, url: '/search/tz');

    $cb->setValue('Europe/Oslo');

    expect($cb->value->value)->toBe('Europe/Oslo')
        ->and($cb->value->title)->toBe('Europe/Oslo');
});

test('rejects value not confirmed by search handler', function () {
    $cb = new Combobox(
        key: 'tz',
        title: 'Timezone',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $cb->onSearch(function (string $query, string $key) {
        // Only returns Europe/Oslo — never "Fake/Zone"
        return [new EnumOption('Europe/Oslo', 'Europe/Oslo', 'CET')];
    }, url: '/search/tz');

    expect(fn() => $cb->setValue('Fake/Zone'))
        ->toThrow(InvalidSettingState::class, 'not a valid option');
});

test('search handler filters results', function () {
    $cb = new Combobox(
        key: 'tz',
        title: 'Timezone',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $allZones = [
        new EnumOption('Europe/Oslo', 'Europe/Oslo', null),
        new EnumOption('Europe/London', 'Europe/London', null),
        new EnumOption('America/New_York', 'America/New York', null),
    ];

    $cb->onSearch(function (string $query) use ($allZones) {
        $q = mb_strtolower($query);
        return array_values(array_filter(
            $allZones,
            fn(EnumOption $o) => str_contains(mb_strtolower($o->value), $q)
        ));
    }, url: '/search/tz');

    $results = $cb->search('europe');

    expect($results)->toHaveCount(2);
});

test('search falls back to client-side filter without handler', function () {
    $cb = new Combobox(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    $results = $cb->search('nor');

    // Matches "Norway" (title) + all "Northern Europe" (description)
    expect(count($results))->toBeGreaterThanOrEqual(1);
    expect($results[0]->value)->toBe('no');
});

test('hasSearchHandler returns correct value', function () {
    $cb = new Combobox(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($cb->hasSearchHandler())->toBeFalse();

    $cb->onSearch(fn() => [], url: '/search');

    expect($cb->hasSearchHandler())->toBeTrue();
});

test('throws on duplicate option values', function () {
    expect(fn() => new Combobox(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        options: [
            new EnumOption('a', 'A', null),
            new EnumOption('a', 'A dup', null),
        ],
    ))->toThrow(\InvalidArgumentException::class, 'Duplicate');
});

test('cannot modify a non-editable setting', function () {
    $cb = new Combobox(
        key: 'locked',
        title: 'Locked',
        description: null,
        defaultValue: new EnumOption('no', 'Norway', null),
        editable: false,
        isSensitive: false,
        options: comboboxOptions(),
    );

    expect(fn() => $cb->setValue('se'))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('setting same value is a no-op', function () {
    $cb = new Combobox(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: new EnumOption('no', 'Norway', null),
        editable: false,
        isSensitive: false,
        options: comboboxOptions(),
    );

    $result = $cb->setValue('no');
    expect($result)->toBeInstanceOf(Combobox::class);
});

test('supports placeholder', function () {
    $cb = new Combobox(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        placeholder: 'Search countries...',
    );

    expect($cb->placeholder)->toBe('Search countries...');
});

test('toUnsafeArray includes search_url', function () {
    $cb = new Combobox(
        key: 'tz',
        title: 'Timezone',
        description: 'Pick one',
        defaultValue: null,
        editable: true,
        isSensitive: false,
        placeholder: 'Search...',
    );

    $cb->onSearch(fn() => [], url: '/api/search/tz');

    $array = $cb->toUnsafeArray();

    expect($array)->toHaveKeys([
        'key', 'title', 'description', 'value', 'type',
        'is_editable', 'is_sensitive', 'errors', 'is_valid',
        'options', 'placeholder', 'search_url',
    ])
        ->and($array['type'])->toBe('combobox')
        ->and($array['search_url'])->toBe('/api/search/tz')
        ->and($array['options'])->toBe([]);
});

test('toUnsafeArray has null search_url without handler', function () {
    $cb = new Combobox(
        key: 'c',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    $array = $cb->toUnsafeArray();

    expect($array['search_url'])->toBeNull()
        ->and($array['options'])->toHaveCount(5);
});

test('toArray redacts value when sensitive', function () {
    $cb = new Combobox(
        key: 'secret',
        title: 'Secret',
        description: null,
        defaultValue: new EnumOption('no', 'Norway', null),
        editable: true,
        isSensitive: true,
        options: comboboxOptions(),
    );

    $array = $cb->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array)->not->toHaveKey('options');
});

test('can save and reload value', function () {
    $cb = new Combobox(
        key: 'save_combo',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    $cb->setValue('us');
    $cb->save();

    $reloaded = new Combobox(
        key: 'save_combo',
        title: 'C',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        options: comboboxOptions(),
    );

    expect($reloaded->value->value)->toBe('us')
        ->and($reloaded->value->title)->toBe('United States');
});
