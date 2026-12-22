<?php

namespace App\Console\Commands;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Models\Ticket;
use Illuminate\Console\Command;

class TriageReport extends Command
{
    protected $signature = 'tickets:triage-report';

    protected $description = 'Show ticket counts by category and priority, and the average triage time';

    public function handle(): int
    {
        $triaged = Ticket::whereNotNull('triaged_at')
            ->toBase()
            ->get(['category', 'priority', 'created_at', 'triaged_at']);

        $byCategory = $triaged->countBy('category');
        $byPriority = $triaged->countBy('priority');

        $this->table(['Category', 'Tickets'], array_map(
            fn (TicketCategory $category) => [$category->label(), $byCategory->get($category->value, 0)],
            TicketCategory::cases(),
        ));

        $this->table(['Priority', 'Tickets'], array_map(
            fn (TicketPriority $priority) => [$priority->value, $byPriority->get($priority->value, 0)],
            TicketPriority::cases(),
        ));

        $untriaged = Ticket::whereNull('triaged_at');

        $this->line('Triaged: '.$triaged->count());
        $this->line('Needs manual review: '.$untriaged->clone()->where('needs_review', true)->count());
        $this->line('Waiting for triage: '.$untriaged->clone()->where('needs_review', false)->count());

        // From submission to result, so time spent waiting in the queue counts.
        $average = $triaged->avg(
            fn (object $ticket) => strtotime($ticket->triaged_at) - strtotime($ticket->created_at),
        );

        $this->line('Average triage time: '.($average === null ? 'n/a' : number_format($average, 1).' seconds'));

        return self::SUCCESS;
    }
}
