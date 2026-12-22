<?php

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Triage\TriageException;
use App\Triage\TriageResult;

function reply(array $overrides = []): string
{
    return json_encode([
        'category' => 'billing',
        'priority' => 'high',
        'summary' => 'Customer was charged twice.',
        ...$overrides,
    ]);
}

it('parses a valid reply', function () {
    $result = TriageResult::fromJson(reply());

    expect($result->category)->toBe(TicketCategory::Billing)
        ->and($result->priority)->toBe(TicketPriority::High)
        ->and($result->summary)->toBe('Customer was charged twice.');
});

it('accepts JSON inside a Markdown code fence', function () {
    $result = TriageResult::fromJson("```json\n".reply()."\n```");

    expect($result->category)->toBe(TicketCategory::Billing);
});

it('rejects an unusable reply', function (string $json) {
    TriageResult::fromJson($json);
})->throws(TriageException::class)->with([
    'empty' => '',
    'prose' => 'This looks like a billing issue.',
    'prose around JSON' => fn () => 'Here you go: '.reply(),
    'truncated JSON' => '{"category":"billing","priority":',
    'not an object' => '"billing"',
    'null' => 'null',
    'missing key' => '{"category":"billing","priority":"high"}',
    'unknown category' => fn () => reply(['category' => 'sales']),
    'unknown priority' => fn () => reply(['priority' => 'critical']),
    'wrong case' => fn () => reply(['category' => 'Billing']),
    'array for a string' => fn () => reply(['category' => ['billing']]),
    'blank summary' => fn () => reply(['summary' => '  ']),
    'summary too long' => fn () => reply(['summary' => str_repeat('a', 201)]),
    'summary on two lines' => fn () => reply(['summary' => "One\nTwo"]),
]);
