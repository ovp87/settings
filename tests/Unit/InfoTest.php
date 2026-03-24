<?php

declare(strict_types=1);

use Oulaa\Settings\Info;
use Oulaa\Settings\SettingCollection;

test('can be instantiated', function () {
    $info = new Info(
        key: 'notice',
        title: 'Notice',
        description: 'Some helpful context.',
    );

    expect($info)->toBeInstanceOf(Info::class)
        ->and($info->key)->toBe('notice')
        ->and($info->type)->toBe('info')
        ->and($info->title)->toBe('Notice')
        ->and($info->description)->toBe('Some helpful context.');
});

test('value is always null', function () {
    $info = new Info(key: 'i', title: 'I', description: null);

    expect($info->value)->toBeNull();
});

test('is not editable', function () {
    $info = new Info(key: 'i', title: 'I', description: null);

    expect($info->editable)->toBeFalse();
});

test('is not sensitive', function () {
    $info = new Info(key: 'i', title: 'I', description: null);

    expect($info->isSensitive)->toBeFalse();
});

test('setValue is a no-op', function () {
    $info = new Info(key: 'i', title: 'I', description: null);

    $result = $info->setValue('anything');

    expect($result)->toBeInstanceOf(Info::class)
        ->and($info->value)->toBeNull();
});

test('validation always passes', function () {
    $info = new Info(key: 'i', title: 'I', description: null);

    expect($info->validState)->toBeTrue()
        ->and($info->errors)->toBe([]);
});

test('toUnsafeArray returns expected structure', function () {
    $info = new Info(
        key: 'billing',
        title: 'Billing',
        description: 'Your plan is Pro.',
    );

    $array = $info->toUnsafeArray();

    expect($array)->toBe([
        'key'          => 'billing',
        'title'        => 'Billing',
        'description'  => 'Your plan is Pro.',
        'type'         => 'info',
        'is_editable'  => false,
        'is_sensitive'  => false,
    ]);
});

test('toArray returns same as toUnsafeArray', function () {
    $info = new Info(key: 'i', title: 'I', description: 'desc');

    expect($info->toArray())->toBe($info->toUnsafeArray());
});

test('fits into SettingCollection without issues', function () {
    $info = new Info(key: 'notice', title: 'Notice', description: 'Hello');
    $bool = new \Oulaa\Settings\Boolean(
        key: 'flag',
        title: 'Flag',
        description: null,
        defaultValue: false,
        editable: true,
        isSensitive: false,
    );

    $collection = new SettingCollection($info, $bool);
    $array = $collection->toUnsafeArray();

    expect($array['settings'])->toHaveKey('notice')
        ->and($array['settings'])->toHaveKey('flag')
        ->and($array['settings']['notice']['type'])->toBe('info');
});

test('is skipped during save', function () {
    $info = new Info(key: 'notice', title: 'Notice', description: 'Hello');

    $collection = new SettingCollection($info);

    // Should not throw — Info is non-editable and skipped
    $collection->save();

    expect($collection->saved)->toBeTrue();
});

test('description can be null', function () {
    $info = new Info(key: 'i', title: 'I', description: null);

    $array = $info->toUnsafeArray();

    expect($array['description'])->toBeNull();
});
