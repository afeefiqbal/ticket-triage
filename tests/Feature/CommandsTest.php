<?php

use App\Jobs\TriageTicket;
use App\Models\Ticket;
use App\Triage\TriageException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;

it('creates 20 sample tickets and queues them', function () {
    Queue::fake();

    $this->artisan('tickets:seed-samples')->assertSuccessful();

    expect(Ticket::count())->toBe(20);
    Queue::assertPushed(TriageTicket::class, 20);
});

it('reports counts and the average triage time', function () {
    fakeTriager(
        '{"category":"bug","priority":"high","summary":"One."}',
        '{"category":"bug","priority":"low","summary":"Two."}',
        new TriageException,
        new TriageException,
    );
    [$first, $second] = Ticket::factory()->count(3)->create();

    foreach ([[$first, 2], [$second, 5]] as [$ticket, $seconds]) {
        $ticket = $ticket->fresh();
        $ticket->forceFill(['triaged_at' => $ticket->created_at->addSeconds($seconds)])->save();
    }

    Artisan::call('tickets:triage-report');

    expect(Artisan::output())
        ->toMatch('/bug\s+\|\s+2/')
        ->toMatch('/billing\s+\|\s+0/')
        ->toMatch('/high\s+\|\s+1/')
        ->toMatch('/low\s+\|\s+1/')
        ->toContain('Triaged: 2', 'Needs manual review: 1', 'Waiting for triage: 0')
        ->toContain('Average triage time: 3.5 seconds');
});

it('reports on an empty database', function () {
    $this->artisan('tickets:triage-report')
        ->expectsOutputToContain('Average triage time: n/a')
        ->assertSuccessful();
});
