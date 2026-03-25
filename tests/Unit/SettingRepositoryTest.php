<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;
use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Exceptions\SettingConfigurationException;
use Oulaa\Settings\Models\Setting;
use Oulaa\Settings\Repositories\SettingRepository;

beforeEach(function () {
    $this->repository = new SettingRepository();
});

test('findByKey returns model when setting exists', function () {
    Setting::create([
        'key' => 'test_key',
        'value' => 'test_value',
        'type' => 'text',
    ]);

    $result = $this->repository->findByKey('test_key');

    expect($result)->toBeInstanceOf(Setting::class)
        ->and($result->key)->toBe('test_key');
});

test('findByKey returns null when setting does not exist', function () {
    $result = $this->repository->findByKey('non_existent_key');

    expect($result)->toBeNull();
});

test('getValueByKey returns decoded JSON value', function () {
    Setting::create([
        'key' => 'json_setting',
        'value' => ['foo' => 'bar', 'nested' => ['value' => 123]],
        'type' => 'text',
    ]);

    $result = $this->repository->getValueByKey('json_setting');

    expect($result)->toBeArray()
        ->and($result['foo'])->toBe('bar')
        ->and($result['nested']['value'])->toBe(123);
});

test('getValueByKey returns null for non-existent key', function () {
    $result = $this->repository->getValueByKey('non_existent');

    expect($result)->toBeNull();
});

test('getValueByKey returns string values correctly', function () {
    Setting::create([
        'key' => 'plain_string',
        'value' => 'hello world',
        'type' => 'text',
    ]);

    $result = $this->repository->getValueByKey('plain_string');

    expect($result)->toBe('hello world');
});

test('getValueByKey handles boolean JSON values', function () {
    Setting::create([
        'key' => 'boolean_setting',
        'value' => true,
        'type' => 'boolean',
    ]);

    $result = $this->repository->getValueByKey('boolean_setting');

    expect($result)->toBeTrue();
});

test('getValueByKey handles numeric JSON values', function () {
    Setting::create([
        'key' => 'numeric_setting',
        'value' => 42,
        'type' => 'int_range',
    ]);

    $result = $this->repository->getValueByKey('numeric_setting');

    expect($result)->toBe(42);
});

test('getValueByKey handles null JSON values', function () {
    Setting::create([
        'key' => 'null_setting',
        'value' => null,
        'type' => 'text',
    ]);

    $result = $this->repository->getValueByKey('null_setting');

    expect($result)->toBeNull();
});

test('updateOrCreate creates new setting when it does not exist', function () {
    $result = $this->repository->updateOrCreate('new_key', 'new_value', 'text');

    expect($result)->toBeInstanceOf(Setting::class)
        ->and($result->key)->toBe('new_key')
        ->and($result->type)->toBe('text');

    // Verify in database — Eloquent cast decodes automatically
    $dbRecord = Setting::where('key', 'new_key')->first();
    expect($dbRecord)->not->toBeNull()
        ->and($dbRecord->value)->toBe('new_value');
});

test('updateOrCreate updates existing setting', function () {
    Setting::create([
        'key' => 'existing_key',
        'value' => 'old_value',
        'type' => 'text',
    ]);

    $result = $this->repository->updateOrCreate('existing_key', 'new_value', 'text');

    expect($result)->toBeInstanceOf(Setting::class);

    $dbRecord = Setting::where('key', 'existing_key')->first();
    expect($dbRecord->value)->toBe('new_value');
});

test('updateOrCreate throws exception on type mismatch', function () {
    Setting::create([
        'key' => 'typed_setting',
        'value' => 'value',
        'type' => 'text',
    ]);

    expect(fn() => $this->repository->updateOrCreate('typed_setting', 123, 'int_range'))
        ->toThrow(SettingConfigurationException::class, "key 'typed_setting' has stored type 'text', cannot save as 'int_range'");
});

test('updateOrCreate does not save if value unchanged', function () {
    $original = Setting::create([
        'key' => 'unchanged_key',
        'value' => 'same_value',
        'type' => 'text',
    ]);

    $originalUpdatedAt = $original->updated_at;

    // Advance the clock so a spurious save would produce a different timestamp
    $this->travel(1)->seconds();

    $this->repository->updateOrCreate('unchanged_key', 'same_value', 'text');

    $updated = Setting::where('key', 'unchanged_key')->first();
    expect($updated->updated_at->equalTo($originalUpdatedAt))->toBeTrue();
});

test('updateOrCreate handles array values', function () {
    $arrayValue = ['key1' => 'value1', 'key2' => ['nested' => 'value2']];

    $result = $this->repository->updateOrCreate('array_setting', $arrayValue, 'text');

    expect($result)->toBeInstanceOf(Setting::class);

    $dbRecord = Setting::where('key', 'array_setting')->first();
    expect($dbRecord->value)->toBe($arrayValue);
});

test('updateOrCreate handles null values', function () {
    $result = $this->repository->updateOrCreate('null_setting', null, 'text');

    expect($result)->toBeInstanceOf(Setting::class);

    $dbRecord = Setting::where('key', 'null_setting')->first();
    expect($dbRecord->value)->toBeNull();
});

test('updateOrCreate handles boolean values', function () {
    $result = $this->repository->updateOrCreate('bool_setting', true, 'boolean');

    expect($result)->toBeInstanceOf(Setting::class);

    $dbRecord = Setting::where('key', 'bool_setting')->first();
    expect($dbRecord->value)->toBeTrue();
});

test('updateOrCreate handles numeric values', function () {
    $result = $this->repository->updateOrCreate('numeric_setting', 42, 'int_range');

    expect($result)->toBeInstanceOf(Setting::class);

    $dbRecord = Setting::where('key', 'numeric_setting')->first();
    expect($dbRecord->value)->toBe(42);
});

test('updateOrCreate handles float values', function () {
    $result = $this->repository->updateOrCreate('float_setting', 3.14, 'float_range');

    expect($result)->toBeInstanceOf(Setting::class);

    $dbRecord = Setting::where('key', 'float_setting')->first();
    expect($dbRecord->value)->toBe(3.14);
});

test('updateOrCreate handles complex nested structures', function () {
    $complexValue = [
        'level1' => [
            'level2' => [
                'level3' => ['a' => 1, 'b' => 2],
                'array' => [1, 2, 3]
            ],
            'boolean' => true,
            'null' => null
        ]
    ];

    $result = $this->repository->updateOrCreate('complex_setting', $complexValue, 'text');

    $dbRecord = Setting::where('key', 'complex_setting')->first();
    expect($dbRecord->value)->toBe($complexValue);
});

test('makeModel returns configured model class', function () {
    $reflection = new ReflectionClass($this->repository);
    $method = $reflection->getMethod('makeModel');
    $method->setAccessible(true);

    $model = $method->invoke($this->repository);

    expect($model)->toBeInstanceOf(Setting::class);
});

test('makeModel throws exception for non-eloquent model', function () {
    Config::set('oulaa.setting_model', \stdClass::class);

    $repository = new SettingRepository();
    $reflection = new ReflectionClass($repository);
    $method = $reflection->getMethod('makeModel');
    $method->setAccessible(true);

    expect(fn() => $method->invoke($repository))
        ->toThrow(InvalidArgumentException::class, 'setting_model must be an eloquent model');

    Config::set('oulaa.setting_model', Setting::class);
});

test('handles empty string values', function () {
    $result = $this->repository->updateOrCreate('empty_string', '', 'text');

    $dbRecord = Setting::where('key', 'empty_string')->first();
    expect($dbRecord->value)->toBe('');
});

test('handles special characters in values', function () {
    $specialValue = 'Value with "quotes", <tags>, & ampersands';

    $result = $this->repository->updateOrCreate('special_chars', $specialValue, 'text');

    $dbRecord = Setting::where('key', 'special_chars')->first();
    expect($dbRecord->value)->toBe($specialValue);
});

test('handles unicode characters in values', function () {
    $unicodeValue = '🎉 Hello 世界 Ñoño';

    $result = $this->repository->updateOrCreate('unicode_setting', $unicodeValue, 'text');

    $dbRecord = Setting::where('key', 'unicode_setting')->first();
    expect($dbRecord->value)->toBe($unicodeValue);
});

test('multiple updateOrCreate calls maintain correct state', function () {
    // Create
    $this->repository->updateOrCreate('multi_key', 'value1', 'text');
    expect(Setting::where('key', 'multi_key')->count())->toBe(1);

    // Update
    $this->repository->updateOrCreate('multi_key', 'value2', 'text');
    expect(Setting::where('key', 'multi_key')->count())->toBe(1);

    // Verify final value
    $final = Setting::where('key', 'multi_key')->first();
    expect($final->value)->toBe('value2');
});

test('get returns stored value', function () {
    Setting::create(['key' => 'name', 'value' => 'My App', 'type' => 'text']);

    expect($this->repository->get('name'))->toBe('My App');
});

test('get returns default when key does not exist', function () {
    expect($this->repository->get('missing', 'fallback'))->toBe('fallback');
});

test('get returns null when key does not exist and no default', function () {
    expect($this->repository->get('missing'))->toBeNull();
});

test('get returns stored value even when default is provided', function () {
    Setting::create(['key' => 'name', 'value' => 'Stored', 'type' => 'text']);

    expect($this->repository->get('name', 'Default'))->toBe('Stored');
});

test('setting helper returns stored value', function () {
    Setting::create(['key' => 'site_name', 'value' => 'Test Site', 'type' => 'text']);

    expect(setting('site_name'))->toBe('Test Site');
});

test('setting helper returns default when key missing', function () {
    expect(setting('missing_key', 'fallback'))->toBe('fallback');
});

test('concurrent keys are stored independently', function () {
    $this->repository->updateOrCreate('key1', 'value1', 'text');
    $this->repository->updateOrCreate('key2', 'value2', 'text');
    $this->repository->updateOrCreate('key3', 'value3', 'text');

    expect(Setting::count())->toBe(3);

    $key1Value = $this->repository->getValueByKey('key1');
    $key2Value = $this->repository->getValueByKey('key2');
    $key3Value = $this->repository->getValueByKey('key3');

    expect($key1Value)->toBe('value1')
        ->and($key2Value)->toBe('value2')
        ->and($key3Value)->toBe('value3');
});
