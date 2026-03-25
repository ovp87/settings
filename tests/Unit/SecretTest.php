<?php

declare(strict_types=1);

use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Secret;

test('can be instantiated with required parameters', function () {
    $secret = new Secret(
        key: 'api_key',
        title: 'API Key',
        description: 'Your API key',
        defaultValue: null,
        editable: true,
        isSensitive: true,
    );

    expect($secret)->toBeInstanceOf(Secret::class)
        ->and($secret->key)->toBe('api_key')
        ->and($secret->title)->toBe('API Key')
        ->and($secret->type)->toBe('secret')
        ->and($secret->value)->toBeNull();
});

test('initializes with default value', function () {
    $secret = new Secret(
        key: 'token',
        title: 'Token',
        description: null,
        defaultValue: 'sk-default',
        editable: true,
        isSensitive: true,
    );

    expect($secret->value)->toBe('sk-default');
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_secret',
        'value' => json_encode('sk-stored-value'),
        'type' => 'secret',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $secret = new Secret(
        key: 'stored_secret',
        title: 'Stored',
        description: null,
        defaultValue: 'fallback',
        editable: true,
        isSensitive: true,
    );

    expect($secret->value)->toBe('sk-stored-value');
});

test('can set a new value', function () {
    $secret = new Secret(
        key: 's',
        title: 'S',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: true,
    );

    $secret->setValue('new-secret');

    expect($secret->value)->toBe('new-secret')
        ->and($secret->validState)->toBeTrue();
});

test('respects default max length validation', function () {
    $secret = new Secret(
        key: 's',
        title: 'S',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $secret->setValue(str_repeat('x', 256));

    expect($secret->validState)->toBeFalse()
        ->and($secret->errors)->not->toBeEmpty();
});

test('accepts custom validation rules', function () {
    $secret = new Secret(
        key: 's',
        title: 'S',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['required', 'string', 'min:10'],
    );

    $secret->setValue('short');

    expect($secret->validState)->toBeFalse();
});

test('supports placeholder', function () {
    $secret = new Secret(
        key: 's',
        title: 'S',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        placeholder: 'sk-...',
    );

    expect($secret->placeholder)->toBe('sk-...');
});

test('toArray redacts value when sensitive', function () {
    $secret = new Secret(
        key: 'api_key',
        title: 'API Key',
        description: null,
        defaultValue: 'sk-secret',
        editable: true,
        isSensitive: true,
    );

    $array = $secret->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array['type'])->toBe('secret')
        ->and($array)->not->toHaveKey('placeholder');
});

test('toUnsafeArray returns full data', function () {
    $secret = new Secret(
        key: 'api_key',
        title: 'API Key',
        description: 'Enter key',
        defaultValue: 'sk-secret',
        editable: true,
        isSensitive: true,
        placeholder: 'sk-...',
    );

    $array = $secret->toUnsafeArray();

    expect($array)->toHaveKeys([
        'key', 'title', 'description', 'value', 'type',
        'is_editable', 'is_sensitive', 'errors', 'is_valid',
        'placeholder',
    ])
        ->and($array['value'])->toBe('sk-secret')
        ->and($array['placeholder'])->toBe('sk-...')
        ->and($array['type'])->toBe('secret');
});

test('toArray returns full data when not sensitive', function () {
    $secret = new Secret(
        key: 's',
        title: 'S',
        description: null,
        defaultValue: 'visible',
        editable: true,
        isSensitive: false,
        placeholder: 'hint',
    );

    $array = $secret->toArray();

    expect($array['value'])->toBe('visible')
        ->and($array['placeholder'])->toBe('hint');
});

test('cannot modify a non-editable setting', function () {
    $secret = new Secret(
        key: 'locked',
        title: 'Locked',
        description: null,
        defaultValue: 'fixed',
        editable: false,
        isSensitive: false,
    );

    expect(fn() => $secret->setValue('changed'))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('can save and reload value', function () {
    $secret = new Secret(
        key: 'save_secret',
        title: 'S',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    $secret->setValue('persisted-value');
    $secret->save();

    $reloaded = new Secret(
        key: 'save_secret',
        title: 'S',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
    );

    expect($reloaded->value)->toBe('persisted-value');
});

test('sensitive secret ignores null setValue to prevent accidental wipe', function () {
    $secret = new Secret(
        key: 'api_key',
        title: 'API Key',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: true,
    );

    $secret->setValue('sk-real-key');
    $secret->save();

    // Simulate what happens when the frontend sends null back
    // (because the value was redacted and never touched)
    $reloaded = new Secret(
        key: 'api_key',
        title: 'API Key',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: true,
    );

    expect($reloaded->value)->toBe('sk-real-key');

    $reloaded->setValue(null);

    // Value should be preserved, not wiped
    expect($reloaded->value)->toBe('sk-real-key');
});

test('sensitive secret allows explicit string replacement', function () {
    $secret = new Secret(
        key: 'replace_key',
        title: 'Key',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: true,
    );

    $secret->setValue('old-key');
    $secret->save();

    $reloaded = new Secret(
        key: 'replace_key',
        title: 'Key',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: true,
    );

    $reloaded->setValue('new-key');

    expect($reloaded->value)->toBe('new-key');
});

test('non-sensitive secret allows null setValue', function () {
    $secret = new Secret(
        key: 's',
        title: 'S',
        description: null,
        defaultValue: 'has-value',
        editable: true,
        isSensitive: false,
    );

    $secret->setValue(null);

    expect($secret->value)->toBeNull();
});

test('sensitive secret with no stored value allows null', function () {
    $secret = new Secret(
        key: 'empty_sensitive',
        title: 'S',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: true,
    );

    // Value is already null, setting null again should be a no-op (same value)
    $secret->setValue(null);

    expect($secret->value)->toBeNull();
});

test('null value passes validation with nullable rule', function () {
    $secret = new Secret(
        key: 's',
        title: 'S',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['nullable', 'string', 'max:255'],
    );

    expect($secret->value)->toBeNull()
        ->and($secret->validState)->toBeTrue();
});
