<?php

use App\Models\Ticket;
use App\Triage\TriageException;
use Illuminate\Support\Facades\Queue;

it('lists triaged, failed and waiting tickets', function () {
    fakeTriager(
        '{"category":"feature_request","priority":"low","summary":"Wants <b>dark mode</b>."}',
        new TriageException,
        new TriageException,
    );
    Ticket::factory()->count(2)->create();
    Queue::fake();
    Ticket::factory()->create();

    $this->get('/tickets')
        ->assertOk()
        ->assertSee('feature request')
        ->assertSee('Wants <b>dark mode</b>.') // escaped
        ->assertSee('Needs manual review')
        ->assertSee('Waiting for triage');
});

it('creates a ticket from the form', function () {
    $this->post('/tickets', [
        'customer_email' => 'ana@example.com',
        'subject' => 'Help',
        'body' => 'It broke.',
    ])->assertRedirect('/tickets');

    expect(Ticket::sole()->customer_email)->toBe('ana@example.com');
});

it('rejects an incomplete form', function () {
    $this->post('/tickets', ['customer_email' => 'nope'])
        ->assertSessionHasErrors(['customer_email', 'subject', 'body']);

    expect(Ticket::count())->toBe(0);
});
