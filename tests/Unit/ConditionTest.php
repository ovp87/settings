<?php

declare(strict_types=1);

use Oulaa\Settings\Condition;

test('equals evaluates correctly', function () {
    $condition = Condition::equals('key', 'custom');

    expect($condition->evaluate('custom'))->toBeTrue()
        ->and($condition->evaluate('other'))->toBeFalse();
});

test('notEquals evaluates correctly', function () {
    $condition = Condition::notEquals('key', 'custom');

    expect($condition->evaluate('other'))->toBeTrue()
        ->and($condition->evaluate('custom'))->toBeFalse();
});

test('in evaluates correctly', function () {
    $condition = Condition::in('key', ['a', 'b', 'c']);

    expect($condition->evaluate('b'))->toBeTrue()
        ->and($condition->evaluate('d'))->toBeFalse();
});

test('notIn evaluates correctly', function () {
    $condition = Condition::notIn('key', ['a', 'b']);

    expect($condition->evaluate('c'))->toBeTrue()
        ->and($condition->evaluate('a'))->toBeFalse();
});

test('truthy evaluates correctly', function () {
    $condition = Condition::truthy('key');

    expect($condition->evaluate(true))->toBeTrue()
        ->and($condition->evaluate(1))->toBeTrue()
        ->and($condition->evaluate('yes'))->toBeTrue()
        ->and($condition->evaluate(false))->toBeFalse()
        ->and($condition->evaluate(0))->toBeFalse()
        ->and($condition->evaluate(null))->toBeFalse();
});

test('falsy evaluates correctly', function () {
    $condition = Condition::falsy('key');

    expect($condition->evaluate(false))->toBeTrue()
        ->and($condition->evaluate(null))->toBeTrue()
        ->and($condition->evaluate(true))->toBeFalse();
});

test('toArray returns expected structure', function () {
    $condition = Condition::in('provider', ['sendgrid', 'mailgun']);

    expect($condition->toArray())->toBe([
        'key'      => 'provider',
        'operator' => 'in',
        'value'    => ['sendgrid', 'mailgun'],
    ]);
});

test('equals uses strict comparison', function () {
    // "1" !== 1 with strict comparison
    $condition = Condition::equals('key', 1);

    expect($condition->evaluate('1'))->toBeFalse();
    expect($condition->evaluate(1))->toBeTrue();

    // 0 !== 'false' with strict comparison (was true with loose)
    $condition2 = Condition::equals('key', 0);
    expect($condition2->evaluate('false'))->toBeFalse();
    expect($condition2->evaluate(0))->toBeTrue();
});

test('contains evaluates correctly for arrays', function () {
    $condition = Condition::contains('channels', 'slack');

    expect($condition->evaluate(['email', 'slack']))->toBeTrue()
        ->and($condition->evaluate(['email', 'sms']))->toBeFalse()
        ->and($condition->evaluate('slack'))->toBeFalse(); // not an array
});

test('notContains evaluates correctly for arrays', function () {
    $condition = Condition::notContains('channels', 'slack');

    expect($condition->evaluate(['email', 'sms']))->toBeTrue()
        ->and($condition->evaluate(['email', 'slack']))->toBeFalse()
        ->and($condition->evaluate('not-array'))->toBeTrue(); // not an array
});

test('truthy treats empty array as falsy', function () {
    $condition = Condition::truthy('key');

    expect($condition->evaluate([]))->toBeFalse()
        ->and($condition->evaluate(['a']))->toBeTrue();
});

test('falsy treats empty array as truthy', function () {
    $condition = Condition::falsy('key');

    expect($condition->evaluate([]))->toBeTrue()
        ->and($condition->evaluate(['a']))->toBeFalse();
});
