<?php

declare(strict_types=1);

use Oulaa\Settings\Exceptions\InvalidSettingState;
use Oulaa\Settings\Text;

test('can be instantiated with required parameters', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: 'A test text setting',
        defaultValue: 'default value',
        editable: true,
        isSensitive: false
    );

    expect($text)->toBeInstanceOf(Text::class)
        ->and($text->key)->toBe('test_text')
        ->and($text->title)->toBe('Test Text')
        ->and($text->description)->toBe('A test text setting')
        ->and($text->editable)->toBeTrue()
        ->and($text->isSensitive)->toBeFalse()
        ->and($text->type)->toBe('text');
});

test('initializes with default value when no stored value exists', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: 'Default Text',
        editable: true,
        isSensitive: false
    );

    expect($text->value)->toBe('Default Text');
});

test('initializes with null value when no default provided', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    expect($text->value)->toBeNull();
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_text',
        'value' => json_encode('Stored Value'),
        'type' => 'text',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $text = new Text(
        key: 'stored_text',
        title: 'Stored Text',
        description: null,
        defaultValue: 'Default',
        editable: true,
        isSensitive: false
    );

    expect($text->value)->toBe('Stored Value');
});

test('can set a new text value', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $text->setValue('New Value');

    expect($text->value)->toBe('New Value');
});

test('validates successfully with valid text values', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $text->setValue('Valid text');

    expect($text->validState)->toBeTrue()
        ->and($text->errors)->toBeEmpty();
});

test('respects default max length validation rule', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    // Set a string longer than 255 characters
    $longString = str_repeat('a', 256);
    $text->setValue($longString);

    expect($text->validState)->toBeFalse()
        ->and($text->errors)->not->toBeEmpty();
});

test('can accept custom validation rules', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'email']
    );

    $text->setValue('not-an-email');

    expect($text->validState)->toBeFalse()
        ->and($text->errors)->not->toBeEmpty();
});

test('validates email format when email rule is applied', function () {
    $text = new Text(
        key: 'test_email',
        title: 'Email',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'email']
    );

    $text->setValue('valid@email.com');

    expect($text->validState)->toBeTrue()
        ->and($text->errors)->toBeEmpty();
});

test('can override max length with custom rule', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'max:10']
    );

    $text->setValue('12345678901'); // 11 characters

    expect($text->validState)->toBeFalse()
        ->and($text->errors)->not->toBeEmpty();
});

test('validates with min length rule', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'min:5']
    );

    $text->setValue('abc'); // 3 characters

    expect($text->validState)->toBeFalse()
        ->and($text->errors)->not->toBeEmpty();
});

test('supports placeholder text', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        placeholder: 'Enter your text here'
    );

    expect($text->placeholder)->toBe('Enter your text here');
});

test('toArray returns correct structure for non-sensitive setting', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: 'A description',
        defaultValue: 'default',
        editable: true,
        isSensitive: false,
        placeholder: 'Enter text'
    );

    $array = $text->toArray();

    expect($array)->toHaveKeys([
        'key',
        'title',
        'description',
        'value',
        'is_editable',
        'errors',
        'is_valid',
        'is_sensitive',
        'type',
        'placeholder'
    ])
        ->and($array['key'])->toBe('test_text')
        ->and($array['title'])->toBe('Test Text')
        ->and($array['description'])->toBe('A description')
        ->and($array['value'])->toBe('default')
        ->and($array['is_editable'])->toBeTrue()
        ->and($array['is_sensitive'])->toBeFalse()
        ->and($array['type'])->toBe('text')
        ->and($array['placeholder'])->toBe('Enter text');
});

test('toArray redacts value and default_value when sensitive', function () {
    $text = new Text(
        key: 'api_key',
        title: 'API Key',
        description: null,
        defaultValue: 'sk-default-secret',
        editable: true,
        isSensitive: true
    );

    $text->setValue('sk-live-secret-key');
    $array = $text->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array['key'])->toBe('api_key')
        ->and($array)->not->toHaveKey('placeholder');
});

test('toUnsafeArray returns data for sensitive setting', function () {
    $text = new Text(
        key: 'api_key',
        title: 'API Key',
        description: null,
        defaultValue: 'secret-key',
        editable: true,
        isSensitive: true
    );

    $array = $text->toUnsafeArray();

    expect($array)->toHaveKey('value')
        ->and($array['value'])->toBe('secret-key')
        ->and($array['is_sensitive'])->toBeTrue();
});

test('can save an editable setting', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $text->setValue('Saved Value');
    $result = $text->save();

    expect($result)->toBeInstanceOf(Text::class);

    // Verify it was saved to database
    $record = \Illuminate\Support\Facades\DB::table('oulaa_settings')
        ->where('key', 'test_text')
        ->first();

    expect($record)->not->toBeNull()
        ->and(json_decode($record->value))->toBe('Saved Value');
});

test('cannot modify a non-editable setting', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: 'default',
        editable: false,
        isSensitive: false
    );

    // Trying to change the value should throw
    expect(fn() => $text->setValue('New Value'))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('non-editable setting can be set to its current value', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: 'default',
        editable: false,
        isSensitive: false
    );

    // Setting to the same value should work (e.g., form resubmission)
    $result = $text->setValue('default');

    expect($result)->toBeInstanceOf(Text::class)
        ->and($text->value)->toBe('default');
});

test('cannot save setting with validation errors', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'max:5']
    );

    $text->setValue('Too long text');

    expect(fn() => $text->save())
        ->toThrow(InvalidSettingState::class);
});

test('setValue returns self for method chaining', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $result = $text->setValue('value');

    expect($result)->toBe($text);
});

test('handles empty string value', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $text->setValue('');

    expect($text->value)->toBe('')
        ->and($text->validState)->toBeTrue();
});

test('handles null description', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    expect($text->description)->toBeNull();
});

test('handles null placeholder', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        placeholder: null
    );

    expect($text->placeholder)->toBeNull();
});

test('preserves string type for text value', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $text->setValue('Some text');

    expect($text->value)->toBe('Some text')
        ->and($text->value)->toBeString();
});

test('handles special characters in text', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $specialText = 'Text with "quotes", <tags>, & ampersands';
    $text->setValue($specialText);

    expect($text->value)->toBe($specialText);
});

test('handles unicode characters', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $unicodeText = '🎉 Hello 世界 Ñoño';
    $text->setValue($unicodeText);

    expect($text->value)->toBe($unicodeText);
});

test('updates validation state when value changes', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: 'initial',
        editable: true,
        isSensitive: false
    );

    expect($text->validState)->toBeTrue();

    $text->setValue('updated');

    expect($text->validState)->toBeTrue()
        ->and($text->errors)->toBeEmpty();
});

test('required rule validation fails for empty string', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['required', 'string']
    );

    $text->setValue('');

    expect($text->validState)->toBeFalse()
        ->and($text->errors)->not->toBeEmpty();
});

test('required rule validation passes for non-empty string', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['required', 'string']
    );

    $text->setValue('Not empty');

    expect($text->validState)->toBeTrue()
        ->and($text->errors)->toBeEmpty();
});

test('url validation works correctly', function () {
    $text = new Text(
        key: 'test_url',
        title: 'Website URL',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'url']
    );

    $text->setValue('https://example.com');

    expect($text->validState)->toBeTrue()
        ->and($text->errors)->toBeEmpty();
});

test('url validation fails for invalid url', function () {
    $text = new Text(
        key: 'test_url',
        title: 'Website URL',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'url']
    );

    $text->setValue('not a url');

    expect($text->validState)->toBeFalse()
        ->and($text->errors)->not->toBeEmpty();
});

test('regex validation works correctly', function () {
    $text = new Text(
        key: 'test_code',
        title: 'Postal Code',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'regex:/^[A-Z]{2}[0-9]{4}$/']
    );

    $text->setValue('AB1234');

    expect($text->validState)->toBeTrue()
        ->and($text->errors)->toBeEmpty();
});

test('can save and reload value', function () {
    $text = new Text(
        key: 'test_persist',
        title: 'Test Persistence',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $text->setValue('Original Value');
    $text->save();

    // Create a new instance with the same key
    $reloaded = new Text(
        key: 'test_persist',
        title: 'Test Persistence',
        description: null,
        defaultValue: 'Different Default',
        editable: true,
        isSensitive: false
    );

    expect($reloaded->value)->toBe('Original Value');
});

    test('maxLength property is included in toArray', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: 'Test',
        editable: true,
        isSensitive: false,
        maxLength: 100
    );

    $array = $text->toArray();

    expect($array)->toHaveKey('max_length')
        ->and($array['max_length'])->toBe(100);
});

test('maxLength null when not specified', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: 'Test',
        editable: true,
        isSensitive: false
    );

    $array = $text->toArray();

    expect($array)->toHaveKey('max_length')
        ->and($array['max_length'])->toBeNull();
});

test('maxLength updates validation rules', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: 'Test',
        editable: true,
        isSensitive: false,
        maxLength: 50
    );

    // Should have max:50 rule instead of default max:255
    expect($text->rules)->toContain('max:50')
        ->and($text->rules)->not->toContain('max:255');
});

test('maxLength validation rejects long strings', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: '',
        editable: true,
        isSensitive: false,
        maxLength: 10
    );

    // Set a value longer than maxLength
    $text->setValue(str_repeat('a', 15));

    expect($text->validState)->toBeFalse()
        ->and($text->errors)->not->toBeEmpty();
});

test('maxLength validation accepts strings within limit', function () {
    $text = new Text(
        key: 'test_text',
        title: 'Test Text',
        description: null,
        defaultValue: '',
        editable: true,
        isSensitive: false,
        maxLength: 20
    );

    $text->setValue('Short string');

    expect($text->validState)->toBeTrue()
        ->and($text->errors)->toBeEmpty();
});
