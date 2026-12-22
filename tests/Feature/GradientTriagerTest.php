<?php

use App\Enums\TicketCategory;
use App\Models\Ticket;
use App\Triage\GradientTriager;
use App\Triage\TriageException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function gradient(?string $key = 'test-key'): GradientTriager
{
    return new GradientTriager($key, 'test-model', 'https://inference.test/v1');
}

function ticket(): Ticket
{
    return Ticket::factory()->make(['subject' => 'Charged twice', 'customer_email' => 'secret@example.com']);
}

it('calls the chat completions endpoint and parses the reply', function () {
    Http::fake(['*' => Http::response(['choices' => [['message' => [
        'content' => '{"category":"billing","priority":"high","summary":"Charged twice."}',
    ]]]])]);

    expect(gradient()->triage(ticket())->category)->toBe(TicketCategory::Billing);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://inference.test/v1/chat/completions'
        && $request->hasHeader('Authorization', 'Bearer test-key')
        && $request['model'] === 'test-model'
        && str_contains($request->body(), 'Charged twice')
        && ! str_contains($request->body(), 'secret@example.com'));
});

it('reports API problems as triage failures', function (Closure $response) {
    Http::fake(['*' => $response()]);

    gradient()->triage(ticket());
})->throws(TriageException::class)->with([
    'server error' => [fn () => Http::response('Oops', 500)],
    'bad key' => [fn () => Http::response(['error' => 'Unauthorized'], 401)],
    'connection failure' => [fn () => Http::failedConnection()],
    'no content' => [fn () => Http::response(['choices' => []])],
]);

it('does not call the API without a key', function () {
    Http::fake();

    expect(fn () => gradient(key: null)->triage(ticket()))->toThrow(TriageException::class, 'GRADIENT_API_KEY');

    Http::assertNothingSent();
});
