<?php

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Jobs\TriageTicket;
use App\Models\Ticket;
use App\Triage\TriageException;
use Illuminate\Support\Facades\Queue;

// Tests use the sync queue, so creating a ticket runs the job straight away.

const VALID_REPLY = '{"category":"bug","priority":"urgent","summary":"Dashboard is down."}';

it('is queued when a ticket is created', function () {
    Queue::fake();

    $ticket = Ticket::factory()->create();

    Queue::assertPushed(TriageTicket::class, 1);
    Queue::assertPushed(fn (TriageTicket $job) => $job->ticket->is($ticket));
});

it('saves the triage result', function () {
    $triager = fakeTriager(VALID_REPLY);

    $ticket = Ticket::factory()->create()->fresh();

    expect($triager->calls)->toBe(1)
        ->and($ticket->category)->toBe(TicketCategory::Bug)
        ->and($ticket->priority)->toBe(TicketPriority::Urgent)
        ->and($ticket->ai_summary)->toBe('Dashboard is down.')
        ->and($ticket->triaged_at)->not->toBeNull()
        ->and($ticket->needs_review)->toBeFalse();
});

it('retries once and recovers', function (string|Throwable $firstReply) {
    $triager = fakeTriager($firstReply, VALID_REPLY);

    $ticket = Ticket::factory()->create()->fresh();

    expect($triager->calls)->toBe(2)
        ->and($ticket->category)->toBe(TicketCategory::Bug)
        ->and($ticket->needs_review)->toBeFalse();
})->with([
    'after bad JSON' => 'not json',
    'after an API error' => fn () => new TriageException('503'),
]);

it('marks the ticket for manual review after a second failure', function (string|Throwable $first, string|Throwable $second) {
    // The third reply is valid: it must never be asked for.
    $triager = fakeTriager($first, $second, VALID_REPLY);

    $ticket = Ticket::factory()->create()->fresh();

    expect($triager->calls)->toBe(2)
        ->and($ticket->needs_review)->toBeTrue()
        ->and($ticket->category)->toBeNull()
        ->and($ticket->priority)->toBeNull()
        ->and($ticket->ai_summary)->toBeNull()
        ->and($ticket->triaged_at)->toBeNull();
})->with([
    'bad JSON twice' => ['not json', '{"category":"sales"}'],
    'API error twice' => fn () => [new TriageException('503'), new TriageException('503')],
    'one of each' => fn () => ['not json', new TriageException('503')],
]);

it('marks the ticket for manual review when the job itself fails', function () {
    Queue::fake();
    $ticket = Ticket::factory()->create();

    (new TriageTicket($ticket))->failed(new RuntimeException('Timed out'));

    expect($ticket->fresh()->needs_review)->toBeTrue();
});

it('does not triage a ticket twice', function () {
    $ticket = Ticket::factory()->create()->fresh();
    $triager = fakeTriager();

    TriageTicket::dispatch($ticket);

    expect($triager->calls)->toBe(0);
});
