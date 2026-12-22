<?php

use App\Triage\FakeTriager;
use App\Triage\TicketTriager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // No test may reach the real API or wait out the retry delay.
        Http::preventStrayRequests();
        Sleep::fake();
        fakeTriager();
    })
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

function fakeTriager(string|Throwable ...$replies): FakeTriager
{
    $fake = new FakeTriager(...$replies);
    app()->instance(TicketTriager::class, $fake);

    return $fake;
}
