<?php

declare(strict_types=1);

use Oulaa\Settings\Tags;
use Oulaa\Settings\EnumOption;
use Oulaa\Settings\Exceptions\InvalidSettingState;

function labelSuggestions(): array
{
    return [
        new EnumOption('bug', 'Bug', 'Something is broken'),
        new EnumOption('feature', 'Feature', 'New functionality'),
        new EnumOption('docs', 'Documentation', 'Docs improvements'),
    ];
}

test('can be instantiated with defaults', function () {
    $tags = new Tags(
        key: 'domains',
        title: 'Domains',
        description: 'Allowed domains',
        defaultValue: ['example.com'],
        editable: true,
        isSensitive: false,
    );

    expect($tags)->toBeInstanceOf(Tags::class)
        ->and($tags->key)->toBe('domains')
        ->and($tags->type)->toBe('tags')
        ->and($tags->value)->toBe(['example.com']);
});

test('can be instantiated with empty defaults', function () {
    $tags = new Tags(
        key: 'tags',
        title: 'Tags',
        description: null,
    );

    expect($tags->value)->toBe([]);
});

test('can set tags', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
    );

    $tags->setValue(['foo', 'bar', 'baz']);

    expect($tags->value)->toBe(['foo', 'bar', 'baz']);
});

test('deduplicates tags', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
    );

    $tags->setValue(['foo', 'bar', 'foo', 'baz', 'bar']);

    expect($tags->value)->toBe(['foo', 'bar', 'baz']);
});

test('trims whitespace from tags', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
    );

    $tags->setValue(['  foo  ', ' bar ']);

    expect($tags->value)->toBe(['foo', 'bar']);
});

test('filters out empty strings', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
    );

    $tags->setValue(['foo', '', '  ', 'bar']);

    expect($tags->value)->toBe(['foo', 'bar']);
});

test('filters out non-string values', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
    );

    $tags->setValue(['foo', 123, null, 'bar']);

    expect($tags->value)->toBe(['foo', 'bar']);
});

test('can set to empty array', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        defaultValue: ['foo'],
        editable: true,
        isSensitive: false,
    );

    $tags->setValue([]);

    expect($tags->value)->toBe([]);
});

test('null is treated as empty array', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        defaultValue: ['foo'],
        editable: true,
        isSensitive: false,
    );

    $tags->setValue(null);

    expect($tags->value)->toBe([]);
});

test('rejects non-array value', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
    );

    expect(fn() => $tags->setValue('not-an-array'))
        ->toThrow(InvalidSettingState::class, 'expects an array');
});

test('enforces minTags', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
        minTags: 2,
    );

    $tags->setValue(['only-one']);

    expect($tags->validState)->toBeFalse()
        ->and($tags->errors)->toContain('At least 2 tag(s) required.');
});

test('enforces maxTags', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
        maxTags: 2,
    );

    $tags->setValue(['a', 'b', 'c']);

    expect($tags->validState)->toBeFalse()
        ->and($tags->errors)->toContain('At most 2 tag(s) allowed.');
});

test('passes when within tag count bounds', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
        minTags: 1,
        maxTags: 3,
    );

    $tags->setValue(['a', 'b']);

    expect($tags->validState)->toBeTrue()
        ->and($tags->errors)->toBe([]);
});

test('throws when minTags > maxTags', function () {
    expect(fn() => new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
        minTags: 5,
        maxTags: 2,
    ))->toThrow(\InvalidArgumentException::class, 'minTags cannot be greater than maxTags');
});

test('cannot modify non-editable setting', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        defaultValue: ['a'],
        editable: false,
        isSensitive: false,
    );

    expect(fn() => $tags->setValue(['b']))
        ->toThrow(InvalidSettingState::class, 'Cannot modify non-editable setting');
});

test('setting same value is a no-op', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        defaultValue: ['a', 'b'],
        editable: false,
        isSensitive: false,
    );

    $result = $tags->setValue(['a', 'b']);
    expect($result)->toBeInstanceOf(Tags::class);
});

test('supports placeholder', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        placeholder: 'Add a domain...',
    );

    expect($tags->placeholder)->toBe('Add a domain...');
});

test('toUnsafeArray includes tag-specific keys', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: 'desc',
        defaultValue: ['a'],
        editable: true,
        isSensitive: false,
        placeholder: 'Add...',
        minTags: 1,
        maxTags: 5,
    );

    $array = $tags->toUnsafeArray();

    expect($array)->toHaveKeys([
        'key', 'title', 'description', 'value', 'type',
        'is_editable', 'is_sensitive', 'errors', 'is_valid',
        'placeholder', 'min_tags', 'max_tags',
    ])
        ->and($array['type'])->toBe('tags')
        ->and($array['value'])->toBe(['a'])
        ->and($array['min_tags'])->toBe(1)
        ->and($array['max_tags'])->toBe(5)
        ->and($array['placeholder'])->toBe('Add...');
});

test('toArray redacts value when sensitive', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        defaultValue: ['secret-tag'],
        editable: true,
        isSensitive: true,
    );

    $array = $tags->toArray();

    expect($array['value'])->toBeNull()
        ->and($array['default_value'])->toBeNull()
        ->and($array['is_sensitive'])->toBeTrue();
});

test('can save and reload value', function () {
    $tags = new Tags(
        key: 'save_tags',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
    );

    $tags->setValue(['alpha', 'beta']);
    $tags->save();

    $reloaded = new Tags(
        key: 'save_tags',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
    );

    expect($reloaded->value)->toBe(['alpha', 'beta']);
});

test('loads stored value from repository', function () {
    \Illuminate\Support\Facades\DB::table('oulaa_settings')->insert([
        'key' => 'stored_tags',
        'value' => json_encode(['x', 'y', 'z']),
        'type' => 'tags',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $tags = new Tags(
        key: 'stored_tags',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
    );

    expect($tags->value)->toBe(['x', 'y', 'z']);
});

// --- Suggestions ---

test('accepts suggestions', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
        suggestions: labelSuggestions(),
    );

    expect($tags->suggestions)->toHaveCount(3);
});

test('throws on duplicate suggestion values', function () {
    expect(fn() => new Tags(
        key: 't',
        title: 'T',
        description: null,
        suggestions: [
            new EnumOption('a', 'A', null),
            new EnumOption('a', 'A dup', null),
        ],
    ))->toThrow(\InvalidArgumentException::class, 'Duplicate suggestion');
});

test('allows custom tags with suggestions by default', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
        suggestions: labelSuggestions(),
        allowCustom: true,
    );

    $tags->setValue(['bug', 'my-custom-tag']);

    expect($tags->validState)->toBeTrue()
        ->and($tags->value)->toBe(['bug', 'my-custom-tag']);
});

test('rejects custom tags when allowCustom is false', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
        suggestions: labelSuggestions(),
        allowCustom: false,
    );

    $tags->setValue(['bug', 'not-a-suggestion']);

    expect($tags->validState)->toBeFalse()
        ->and($tags->errors)->toContain("'not-a-suggestion' is not an allowed tag.");
});

test('accepts only suggestion values when allowCustom is false', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
        suggestions: labelSuggestions(),
        allowCustom: false,
    );

    $tags->setValue(['bug', 'feature']);

    expect($tags->validState)->toBeTrue()
        ->and($tags->value)->toBe(['bug', 'feature']);
});

test('toUnsafeArray includes suggestions and allow_custom', function () {
    $tags = new Tags(
        key: 't',
        title: 'T',
        description: null,
        editable: true,
        isSensitive: false,
        suggestions: labelSuggestions(),
        allowCustom: false,
    );

    $array = $tags->toUnsafeArray();

    expect($array)->toHaveKeys(['suggestions', 'allow_custom'])
        ->and($array['suggestions'])->toHaveCount(3)
        ->and($array['suggestions'][0]['value'])->toBe('bug')
        ->and($array['allow_custom'])->toBeFalse();
});
