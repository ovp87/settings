<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Oulaa\Settings\Repositories\SettingRepository;
use Oulaa\Settings\SettingCollection;
use Oulaa\Settings\SettingsService;
use Oulaa\Settings\Text;

// ─── make() ───────────────────────────────────────────────────────────────────

test('make returns a SettingCollection', function () {
    $service = app(SettingsService::class);

    $collection = $service->make();

    expect($collection)->toBeInstanceOf(SettingCollection::class);
});

test('make with no arguments returns empty collection', function () {
    $service = app(SettingsService::class);

    $collection = $service->make();

    expect($collection->settings)->toBeEmpty();
});

test('make registers passed settings in the collection', function () {
    $service = app(SettingsService::class);

    $collection = $service->make(
        new Text(key: 'name', title: 'Name', description: null, defaultValue: 'John', editable: true, isSensitive: false),
        new Text(key: 'bio', title: 'Bio', description: null, defaultValue: null, editable: true, isSensitive: false),
    );

    expect($collection->settings)->toHaveCount(2)
        ->and($collection->settings)->toHaveKey('name')
        ->and($collection->settings)->toHaveKey('bio');
});

// ─── Singleton / shared repository ────────────────────────────────────────────

test('SettingsService is resolved as a singleton', function () {
    $a = app(SettingsService::class);
    $b = app(SettingsService::class);

    expect($a)->toBe($b);
});

test('SettingRepository is resolved as a singleton', function () {
    $a = app(SettingRepository::class);
    $b = app(SettingRepository::class);

    expect($a)->toBe($b);
});

test('all settings share one DB query regardless of how many are created', function () {
    $queryCount = 0;
    DB::listen(function () use (&$queryCount) {
        $queryCount++;
    });

    $service = app(SettingsService::class);

    $service->make(
        new Text(key: 'a', title: 'A', description: null, defaultValue: null, editable: true, isSensitive: false),
        new Text(key: 'b', title: 'B', description: null, defaultValue: null, editable: true, isSensitive: false),
        new Text(key: 'c', title: 'C', description: null, defaultValue: null, editable: true, isSensitive: false),
    );

    expect($queryCount)->toBe(1);
});

test('second make() call fires no additional DB queries once repository is loaded', function () {
    $service = app(SettingsService::class);

    // Warm the repository
    $service->make(
        new Text(key: 'x', title: 'X', description: null, defaultValue: null, editable: true, isSensitive: false),
    );

    $queryCount = 0;
    DB::listen(function () use (&$queryCount) {
        $queryCount++;
    });

    // Second make() — repository already loaded, no SELECT should fire
    $service->make(
        new Text(key: 'y', title: 'Y', description: null, defaultValue: null, editable: true, isSensitive: false),
        new Text(key: 'z', title: 'Z', description: null, defaultValue: null, editable: true, isSensitive: false),
    );

    expect($queryCount)->toBe(0);
});
