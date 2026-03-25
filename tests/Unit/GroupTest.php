<?php

declare(strict_types=1);

use Oulaa\Settings\Group;
use Oulaa\Settings\Boolean;
use Oulaa\Settings\Text;

test('can be created with make()', function () {
    $group = Group::make('profile', 'Profile', 'Your profile settings');

    expect($group->id)->toBe('profile')
        ->and($group->title)->toBe('Profile')
        ->and($group->description)->toBe('Your profile settings');
});

test('settings() stores items', function () {
    $bool = new Boolean(key: 'flag', title: 'Flag', description: null, defaultValue: false, editable: true, isSensitive: false);

    $group = Group::make('g', 'G')->settings($bool);

    expect($group->getItems())->toHaveCount(1)
        ->and($group->getItems()[0])->toBe($bool);
});

test('flattenSettings extracts all settings', function () {
    $a = new Boolean(key: 'a', title: 'A', description: null, defaultValue: false, editable: true, isSensitive: false);
    $b = new Text(key: 'b', title: 'B', description: null, defaultValue: null, editable: true, isSensitive: false);

    $group = Group::make('g', 'G')->settings($a, $b);

    $flat = $group->flattenSettings();
    expect($flat)->toHaveCount(2)
        ->and($flat[0]->key)->toBe('a')
        ->and($flat[1]->key)->toBe('b');
});

test('flattenSettings works with nested groups', function () {
    $a = new Boolean(key: 'a', title: 'A', description: null, defaultValue: false, editable: true, isSensitive: false);
    $b = new Boolean(key: 'b', title: 'B', description: null, defaultValue: false, editable: true, isSensitive: false);

    $inner = Group::make('inner', 'Inner')->settings($b);
    $outer = Group::make('outer', 'Outer')->settings($a, $inner);

    expect($outer->flattenSettings())->toHaveCount(2);
});

test('collapsible sets flags', function () {
    $group = Group::make('g', 'G')->collapsible();
    $array = $group->toArray();

    expect($array['collapsible'])->toBeTrue()
        ->and($array['collapsed'])->toBeFalse();
});

test('collapsible with collapsed=true', function () {
    $group = Group::make('g', 'G')->collapsible(collapsed: true);
    $array = $group->toArray();

    expect($array['collapsible'])->toBeTrue()
        ->and($array['collapsed'])->toBeTrue();
});

test('toArray returns layout descriptor', function () {
    $a = new Boolean(key: 'a', title: 'A', description: null, defaultValue: false, editable: true, isSensitive: false);

    $group = Group::make('profile', 'Profile', 'Desc')
        ->collapsible()
        ->settings($a);

    $array = $group->toArray();

    expect($array)->toBe([
        'type'        => 'group',
        'id'          => 'profile',
        'title'       => 'Profile',
        'description' => 'Desc',
        'collapsible' => true,
        'collapsed'   => false,
        'children'    => [
            ['type' => 'setting', 'key' => 'a'],
        ],
    ]);
});

test('toArray handles nested groups', function () {
    $a = new Boolean(key: 'a', title: 'A', description: null, defaultValue: false, editable: true, isSensitive: false);
    $inner = Group::make('inner', 'Inner')->settings($a);
    $outer = Group::make('outer', 'Outer')->settings($inner);

    $array = $outer->toArray();

    expect($array['children'])->toHaveCount(1)
        ->and($array['children'][0]['type'])->toBe('group')
        ->and($array['children'][0]['id'])->toBe('inner');
});
