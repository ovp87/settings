<?php

declare(strict_types=1);

use Oulaa\Settings\TextArea;

test('can be instantiated with required parameters', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: 'A test textarea setting',
        defaultValue: 'default value',
        editable: true,
        isSensitive: false
    );

    expect($textArea)->toBeInstanceOf(TextArea::class)
        ->and($textArea->key)->toBe('test_textarea')
        ->and($textArea->title)->toBe('Test TextArea')
        ->and($textArea->description)->toBe('A test textarea setting')
        ->and($textArea->editable)->toBeTrue()
        ->and($textArea->isSensitive)->toBeFalse()
        ->and($textArea->type)->toBe('text_area');
});

test('initializes with default value when no stored value exists', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: 'Default multiline\ntext',
        editable: true,
        isSensitive: false
    );

    expect($textArea->value)->toBe('Default multiline\ntext');
});

test('initializes with null value when no default provided', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    expect($textArea->value)->toBeNull();
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_textarea',
        'value' => json_encode("Stored\nMultiline\nValue"),
        'type' => 'text_area',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $textArea = new TextArea(
        key: 'stored_textarea',
        title: 'Stored TextArea',
        description: null,
        defaultValue: 'Default',
        editable: true,
        isSensitive: false
    );

    expect($textArea->value)->toBe("Stored\nMultiline\nValue");
});

test('can set multiline text value', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $multilineText = "Line 1\nLine 2\nLine 3";
    $textArea->setValue($multilineText);

    expect($textArea->value)->toBe($multilineText);
});

test('validates successfully with valid text values', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $textArea->setValue('Valid multiline text');

    expect($textArea->validState)->toBeTrue()
        ->and($textArea->errors)->toBeEmpty();
});

test('does not have max length limit by default', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    // Set a string longer than 255 characters (Text default limit)
    $longString = str_repeat('a', 1000);
    $textArea->setValue($longString);

    // Should pass validation (no max length by default)
    expect($textArea->validState)->toBeTrue()
        ->and($textArea->errors)->toBeEmpty();
});

test('can accept custom validation rules', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'max:100']
    );

    $longString = str_repeat('a', 101);
    $textArea->setValue($longString);

    expect($textArea->validState)->toBeFalse()
        ->and($textArea->errors)->not->toBeEmpty();
});

test('validates with min length rule', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'min:10']
    );

    $textArea->setValue('short');

    expect($textArea->validState)->toBeFalse()
        ->and($textArea->errors)->not->toBeEmpty();
});

test('supports placeholder text', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        placeholder: 'Enter your detailed text here...'
    );

    expect($textArea->placeholder)->toBe('Enter your detailed text here...');
});

test('toArray returns correct structure for non-sensitive setting', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: 'A description',
        defaultValue: 'default',
        editable: true,
        isSensitive: false,
        placeholder: 'Enter text'
    );

    $array = $textArea->toArray();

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
        ->and($array['key'])->toBe('test_textarea')
        ->and($array['title'])->toBe('Test TextArea')
        ->and($array['description'])->toBe('A description')
        ->and($array['value'])->toBe('default')
        ->and($array['is_editable'])->toBeTrue()
        ->and($array['is_sensitive'])->toBeFalse()
        ->and($array['type'])->toBe('text_area')
        ->and($array['placeholder'])->toBe('Enter text');
});

test('toArray redacts value and default_value when sensitive', function () {
    $textArea = new TextArea(
        key: 'sensitive_notes',
        title: 'Sensitive Notes',
        description: null,
        defaultValue: 'default secret content',
        editable: true,
        isSensitive: true
    );

    $textArea->setValue('secret notes here');
    $array = $textArea->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue()
        ->and($array['key'])->toBe('sensitive_notes')
        ->and($array)->not->toHaveKey('placeholder');
});

test('toUnsafeArray returns data for sensitive setting', function () {
    $textArea = new TextArea(
        key: 'sensitive_notes',
        title: 'Sensitive Notes',
        description: null,
        defaultValue: 'secret notes',
        editable: true,
        isSensitive: true
    );

    $array = $textArea->toUnsafeArray();

    expect($array)->toHaveKey('value')
        ->and($array['value'])->toBe('secret notes')
        ->and($array['is_sensitive'])->toBeTrue();
});

test('can save an editable setting', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $textArea->setValue("Saved\nMultiline\nValue");
    $result = $textArea->save();

    expect($result)->toBeInstanceOf(TextArea::class);

    // Verify it was saved to database
    $record = \Illuminate\Support\Facades\DB::table('oulaa_settings')
        ->where('key', 'test_textarea')
        ->first();

    expect($record)->not->toBeNull()
        ->and(json_decode($record->value))->toBe("Saved\nMultiline\nValue");
});

test('cannot modify a non-editable setting', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: 'default',
        editable: false,
        isSensitive: false
    );

    // Trying to change the value should throw
    expect(fn() => $textArea->setValue('New Value'))
        ->toThrow(\Oulaa\Settings\Exceptions\InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('non-editable setting can be set to its current value', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: 'default',
        editable: false,
        isSensitive: false
    );

    // Setting to the same value should work (e.g., form resubmission)
    $result = $textArea->setValue('default');

    expect($result)->toBeInstanceOf(TextArea::class)
        ->and($textArea->value)->toBe('default');
});

test('cannot save setting with validation errors', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'max:10']
    );

    $textArea->setValue('Too long text content');

    expect(fn() => $textArea->save())
        ->toThrow(\Oulaa\Settings\Exceptions\InvalidSettingState::class);
});

test('setValue returns self for method chaining', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $result = $textArea->setValue('value');

    expect($result)->toBe($textArea);
});

test('handles empty string value', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $textArea->setValue('');

    expect($textArea->value)->toBe('')
        ->and($textArea->validState)->toBeTrue();
});

test('handles null description', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    expect($textArea->description)->toBeNull();
});

test('handles null placeholder', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        placeholder: null
    );

    expect($textArea->placeholder)->toBeNull();
});

test('preserves string type for textarea value', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $textArea->setValue('Some text');

    expect($textArea->value)->toBe('Some text')
        ->and($textArea->value)->toBeString();
});

test('handles special characters in text', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $specialText = 'Text with "quotes", <tags>, & ampersands';
    $textArea->setValue($specialText);

    expect($textArea->value)->toBe($specialText);
});

test('handles unicode characters', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $unicodeText = '🎉 Hello 世界 Ñoño';
    $textArea->setValue($unicodeText);

    expect($textArea->value)->toBe($unicodeText);
});

test('updates validation state when value changes', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: 'initial',
        editable: true,
        isSensitive: false
    );

    expect($textArea->validState)->toBeTrue();

    $textArea->setValue('updated');

    expect($textArea->validState)->toBeTrue()
        ->and($textArea->errors)->toBeEmpty();
});

test('required rule validation fails for empty string', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['required', 'string']
    );

    $textArea->setValue('');

    expect($textArea->validState)->toBeFalse()
        ->and($textArea->errors)->not->toBeEmpty();
});

test('required rule validation passes for non-empty string', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['required', 'string']
    );

    $textArea->setValue('Not empty');

    expect($textArea->validState)->toBeTrue()
        ->and($textArea->errors)->toBeEmpty();
});

test('can save and reload value', function () {
    $textArea = new TextArea(
        key: 'test_persist',
        title: 'Test Persistence',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $multilineValue = "Line 1\nLine 2\nLine 3";
    $textArea->setValue($multilineValue);
    $textArea->save();

    // Create a new instance with the same key
    $reloaded = new TextArea(
        key: 'test_persist',
        title: 'Test Persistence',
        description: null,
        defaultValue: 'Different Default',
        editable: true,
        isSensitive: false
    );

    expect($reloaded->value)->toBe($multilineValue);
});

test('handles very long text content', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    // Set a very long string (e.g., 10,000 characters)
    $veryLongText = str_repeat('Lorem ipsum dolor sit amet. ', 357); // ~10,000 chars
    $textArea->setValue($veryLongText);

    expect($textArea->validState)->toBeTrue()
        ->and($textArea->value)->toBe($veryLongText);
});

test('preserves newlines in multiline text', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $textWithNewlines = "First line\nSecond line\n\nFourth line (empty line above)";
    $textArea->setValue($textWithNewlines);

    expect($textArea->value)->toBe($textWithNewlines)
        ->and($textArea->value)->toContain("\n\n"); // Check double newline preserved
});

test('handles tabs and other whitespace', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $textWithWhitespace = "Indented\n\tWith tabs\n    And spaces";
    $textArea->setValue($textWithWhitespace);

    expect($textArea->value)->toBe($textWithWhitespace);
});

test('handles carriage returns', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $textWithCR = "Line 1\r\nLine 2\r\nLine 3"; // Windows-style line endings
    $textArea->setValue($textWithCR);

    expect($textArea->value)->toBe($textWithCR);
});

test('can handle markdown content', function () {
    $textArea = new TextArea(
        key: 'markdown_content',
        title: 'Markdown Content',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $markdown = "# Heading\n\n## Subheading\n\n- List item 1\n- List item 2\n\n**Bold text**";
    $textArea->setValue($markdown);

    expect($textArea->value)->toBe($markdown)
        ->and($textArea->validState)->toBeTrue();
});

test('can handle HTML content', function () {
    $textArea = new TextArea(
        key: 'html_content',
        title: 'HTML Content',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $html = "<div>\n  <h1>Title</h1>\n  <p>Paragraph</p>\n</div>";
    $textArea->setValue($html);

    expect($textArea->value)->toBe($html)
        ->and($textArea->validState)->toBeTrue();
});

test('can handle JSON content', function () {
    $textArea = new TextArea(
        key: 'json_content',
        title: 'JSON Content',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $json = "{\n  \"key\": \"value\",\n  \"nested\": {\n    \"data\": \"here\"\n  }\n}";
    $textArea->setValue($json);

    expect($textArea->value)->toBe($json)
        ->and($textArea->validState)->toBeTrue();
});

test('regex validation for multiline text', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false,
        rules: ['string', 'regex:/^[a-zA-Z\s\n]+$/'] // Only letters, spaces, and newlines
    );

    $textArea->setValue("Valid text\nWith newlines");

    expect($textArea->validState)->toBeTrue();
});

test('can store code snippets', function () {
    $textArea = new TextArea(
        key: 'code_snippet',
        title: 'Code Snippet',
        description: null,
        defaultValue: null,
        editable: true,
        isSensitive: false
    );

    $code = "function hello() {\n  console.log('Hello World');\n  return true;\n}";
    $textArea->setValue($code);

    expect($textArea->value)->toBe($code)
        ->and($textArea->validState)->toBeTrue();
});

test('maxLength property is included in toArray', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: 'Test',
        editable: true,
        isSensitive: false,
        maxLength: 500
    );

    $array = $textArea->toArray();

    expect($array)->toHaveKey('max_length')
        ->and($array['max_length'])->toBe(500);
});

test('rows property is included in toArray', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: 'Test',
        editable: true,
        isSensitive: false,
        rows: 10
    );

    $array = $textArea->toArray();

    expect($array)->toHaveKey('rows')
        ->and($array['rows'])->toBe(10);
});

test('maxLength and rows both null when not specified', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: 'Test',
        editable: true,
        isSensitive: false
    );

    $array = $textArea->toArray();

    expect($array)->toHaveKey('max_length')
        ->and($array['max_length'])->toBeNull()
        ->and($array)->toHaveKey('rows')
        ->and($array['rows'])->toBeNull();
});

test('maxLength updates validation rules for textarea', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: 'Test',
        editable: true,
        isSensitive: false,
        maxLength: 1000
    );

    // Should have max:1000 rule
    expect($textArea->rules)->toContain('max:1000');
});

test('maxLength validation rejects long text in textarea', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: '',
        editable: true,
        isSensitive: false,
        maxLength: 50
    );

    // Set a value longer than maxLength
    $textArea->setValue(str_repeat('This is a long text. ', 10)); // > 50 chars

    expect($textArea->validState)->toBeFalse()
        ->and($textArea->errors)->not->toBeEmpty();
});

test('maxLength validation accepts text within limit in textarea', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: '',
        editable: true,
        isSensitive: false,
        maxLength: 200
    );

    $textArea->setValue("This is a reasonable amount of text\nthat fits within the limit.");

    expect($textArea->validState)->toBeTrue()
        ->and($textArea->errors)->toBeEmpty();
});

test('can set both rows and maxLength together', function () {
    $textArea = new TextArea(
        key: 'test_textarea',
        title: 'Test TextArea',
        description: null,
        defaultValue: '',
        editable: true,
        isSensitive: false,
        rows: 8,
        maxLength: 300
    );

    $array = $textArea->toArray();

    expect($array['rows'])->toBe(8)
        ->and($array['max_length'])->toBe(300)
        ->and($textArea->rules)->toContain('max:300');
});
