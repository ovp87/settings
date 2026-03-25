<?php

declare(strict_types=1);

use Oulaa\Settings\Boolean;
use Oulaa\Settings\Condition;
use Oulaa\Settings\Group;
use Oulaa\Settings\SettingCollection;
use Oulaa\Settings\Text;

test('visibleWhen sets truthy condition when no value given', function () {
    $setting = (new Text(
        key: 'bio', title: 'Bio', description: null, defaultValue: null,
        editable: true, isSensitive: false,
    ))->visibleWhen('enabled');

    expect($setting->condition)->toBeInstanceOf(Condition::class)
        ->and($setting->condition->operator)->toBe('truthy');
});

test('visibleWhen sets equals condition for scalar value', function () {
    $setting = (new Text(
        key: 'host', title: 'Host', description: null, defaultValue: null,
        editable: true, isSensitive: false,
    ))->visibleWhen('provider', 'custom');

    expect($setting->condition->operator)->toBe('equals')
        ->and($setting->condition->value)->toBe('custom');
});

test('visibleWhen sets in condition for array value', function () {
    $setting = (new Text(
        key: 'key', title: 'Key', description: null, defaultValue: null,
        editable: true, isSensitive: false,
    ))->visibleWhen('provider', ['sendgrid', 'mailgun']);

    expect($setting->condition->operator)->toBe('in')
        ->and($setting->condition->value)->toBe(['sendgrid', 'mailgun']);
});

test('hiddenWhen sets falsy condition when no value given', function () {
    $setting = (new Text(
        key: 'basic', title: 'Basic', description: null, defaultValue: null,
        editable: true, isSensitive: false,
    ))->hiddenWhen('advanced');

    expect($setting->condition->operator)->toBe('falsy');
});

test('hiddenWhen sets not_equals condition for scalar', function () {
    $setting = (new Text(
        key: 'x', title: 'X', description: null, defaultValue: null,
        editable: true, isSensitive: false,
    ))->hiddenWhen('mode', 'simple');

    expect($setting->condition->operator)->toBe('not_equals');
});

test('condition is serialized in baseArray', function () {
    $setting = (new Text(
        key: 'bio', title: 'Bio', description: null, defaultValue: null,
        editable: true, isSensitive: false,
    ))->visibleWhen('enabled');

    $array = $setting->toUnsafeArray();

    expect($array)->toHaveKey('condition')
        ->and($array['condition'])->toBe([
            'key'      => 'enabled',
            'operator' => 'truthy',
            'value'    => true,
        ]);
});

test('condition is absent when not set', function () {
    $setting = new Text(
        key: 'bio', title: 'Bio', description: null, defaultValue: null,
        editable: true, isSensitive: false,
    );

    expect($setting->toUnsafeArray())->not->toHaveKey('condition');
});

test('isVisible returns true when condition is met', function () {
    $toggle = new Boolean(key: 'enabled', title: 'E', description: null, defaultValue: true, editable: true, isSensitive: false);
    $bio = (new Text(key: 'bio', title: 'Bio', description: null, defaultValue: null, editable: true, isSensitive: false))
        ->visibleWhen('enabled');

    $collection = new SettingCollection($toggle, $bio);

    expect($collection->isVisible('bio'))->toBeTrue();
});

test('isVisible returns false when condition is not met', function () {
    $toggle = new Boolean(key: 'enabled', title: 'E', description: null, defaultValue: false, editable: true, isSensitive: false);
    $bio = (new Text(key: 'bio', title: 'Bio', description: null, defaultValue: null, editable: true, isSensitive: false))
        ->visibleWhen('enabled');

    $collection = new SettingCollection($toggle, $bio);

    expect($collection->isVisible('bio'))->toBeFalse();
});

test('isVisible returns true when setting has no condition', function () {
    $setting = new Boolean(key: 'flag', title: 'F', description: null, defaultValue: false, editable: true, isSensitive: false);
    $collection = new SettingCollection($setting);

    expect($collection->isVisible('flag'))->toBeTrue();
});

test('invisible settings are skipped during setValues', function () {
    $toggle = new Boolean(key: 'enabled', title: 'E', description: null, defaultValue: false, editable: true, isSensitive: false);
    $bio = (new Text(key: 'bio', title: 'Bio', description: null, defaultValue: null, editable: true, isSensitive: false,
        rules: ['string', 'required', 'min:5'],
    ))->visibleWhen('enabled');

    $collection = new SettingCollection($toggle, $bio);

    // Bio has required rule, but should not error since it's invisible
    $collection->setValues(['enabled' => false, 'bio' => null]);

    expect($collection->hasErrors())->toBeFalse();
});

test('invisible settings are not saved', function () {
    $toggle = new Boolean(key: 'enabled', title: 'E', description: null, defaultValue: false, editable: true, isSensitive: false);
    $bio = (new Text(key: 'bio', title: 'Bio', description: null, defaultValue: 'old', editable: true, isSensitive: false))
        ->visibleWhen('enabled');

    $collection = new SettingCollection($toggle, $bio);
    $collection->setValues(['enabled' => false]);
    $collection->save();

    // Bio value should remain unchanged (not re-persisted)
    expect($bio->value)->toBe('old');
});

test('layout is included in serialized output for grouped collections', function () {
    $setting = new Boolean(key: 'flag', title: 'F', description: null, defaultValue: false, editable: true, isSensitive: false);
    $group = Group::make('g', 'Group')->settings($setting);

    $collection = SettingCollection::fromItems($group);
    $array = $collection->toUnsafeArray();

    expect($array)->toHaveKey('layout')
        ->and($array['layout'][0]['type'])->toBe('group')
        ->and($array['layout'][0]['children'][0]['key'])->toBe('flag');
});

test('contains condition works with array-valued settings', function () {
    $channels = new \Oulaa\Settings\MultiSelect(
        key: 'channels', title: 'Channels', description: null,
        defaultValue: ['email'], editable: true, isSensitive: false,
        options: [
            new \Oulaa\Settings\EnumOption('email', 'Email', null),
            new \Oulaa\Settings\EnumOption('slack', 'Slack', null),
        ],
    );
    $webhook = (new Text(key: 'webhook', title: 'Webhook', description: null, defaultValue: null, editable: true, isSensitive: false))
        ->when(Condition::contains('channels', 'slack'));

    $collection = new SettingCollection($channels, $webhook);

    // Default is ['email'] — slack not selected, webhook should be hidden
    expect($collection->isVisible('webhook'))->toBeFalse();

    // After adding slack, webhook should be visible
    $collection->setValue('channels', ['email', 'slack']);
    expect($collection->isVisible('webhook'))->toBeTrue();
});

test('when() method sets a raw condition', function () {
    $setting = (new Text(key: 'x', title: 'X', description: null, defaultValue: null, editable: true, isSensitive: false))
        ->when(Condition::contains('tags', 'urgent'));

    expect($setting->condition->operator)->toBe('contains')
        ->and($setting->condition->value)->toBe('urgent');
});

test('fromItems mixes groups and standalone settings', function () {
    $standalone = new Boolean(key: 'dark', title: 'Dark', description: null, defaultValue: false, editable: true, isSensitive: false);
    $grouped = new Text(key: 'name', title: 'Name', description: null, defaultValue: null, editable: true, isSensitive: false);
    $group = Group::make('profile', 'Profile')->settings($grouped);

    $collection = SettingCollection::fromItems($standalone, $group);
    $array = $collection->toUnsafeArray();

    expect($array['settings'])->toHaveKey('dark')
        ->and($array['settings'])->toHaveKey('name')
        ->and($array['layout'])->toHaveCount(2)
        ->and($array['layout'][0])->toBe(['type' => 'setting', 'key' => 'dark'])
        ->and($array['layout'][1]['type'])->toBe('group');
});
