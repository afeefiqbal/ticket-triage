<?php

namespace App\Models;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Jobs\TriageTicket;
use App\Triage\TriageResult;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['subject', 'body', 'customer_email'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    protected $attributes = [
        'needs_review' => false,
    ];

    protected static function booted(): void
    {
        static::created(function (Ticket $ticket) {
            TriageTicket::dispatch($ticket)->afterCommit();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => TicketCategory::class,
            'priority' => TicketPriority::class,
            'triaged_at' => 'datetime',
            'needs_review' => 'boolean',
        ];
    }

    public function applyTriage(TriageResult $result): void
    {
        $this->forceFill([
            'category' => $result->category,
            'priority' => $result->priority,
            'ai_summary' => $result->summary,
            'triaged_at' => now(),
            'needs_review' => false,
        ])->save();
    }

    public function markForReview(): void
    {
        $this->forceFill(['needs_review' => true])->save();
    }
}
