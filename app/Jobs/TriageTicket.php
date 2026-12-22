<?php

namespace App\Jobs;

use App\Models\Ticket;
use App\Triage\TicketTriager;
use App\Triage\TriageException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class TriageTicket implements ShouldQueue
{
    use Queueable;

    // The one retry happens inside handle(), so the queue must not add its own.
    public int $tries = 1;

    // Room for two 30-second API calls. Keep it below the queue connection's
    // retry_after (90 by default), or a second worker could pick the job up.
    public int $timeout = 75;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Ticket $ticket) {}

    public function handle(TicketTriager $triager): void
    {
        if ($this->ticket->triaged_at !== null) {
            return;
        }

        try {
            $result = retry(
                times: 2,
                callback: fn () => $triager->triage($this->ticket),
                sleepMilliseconds: 1000,
                when: fn (Throwable $e) => $e instanceof TriageException,
            );
        } catch (TriageException $e) {
            Log::warning('Ticket needs manual review.', [
                'ticket_id' => $this->ticket->id,
                'reason' => $e->getMessage(),
            ]);

            $this->ticket->markForReview();

            return;
        }

        $this->ticket->applyTriage($result);
    }

    /**
     * Safety net for anything handle() does not expect, such as a timeout.
     */
    public function failed(?Throwable $e): void
    {
        $this->ticket->markForReview();
    }
}
