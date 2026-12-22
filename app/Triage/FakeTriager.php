<?php

namespace App\Triage;

use App\Models\Ticket;
use Throwable;

/**
 * Test double. Give it the replies the "model" should send, in order: a string
 * is parsed and validated like a real reply, an exception is thrown. Once the
 * replies run out it returns a valid default.
 */
class FakeTriager implements TicketTriager
{
    public const DEFAULT_REPLY = '{"category":"other","priority":"low","summary":"A test ticket."}';

    public int $calls = 0;

    /** @var array<int, string|Throwable> */
    private array $replies;

    public function __construct(string|Throwable ...$replies)
    {
        $this->replies = array_values($replies);
    }

    public function triage(Ticket $ticket): TriageResult
    {
        $this->calls++;

        $reply = array_shift($this->replies) ?? self::DEFAULT_REPLY;

        if ($reply instanceof Throwable) {
            throw $reply;
        }

        return TriageResult::fromJson($reply);
    }
}
