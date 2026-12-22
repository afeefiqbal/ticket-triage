<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use Illuminate\Console\Command;

class SeedSampleTickets extends Command
{
    protected $signature = 'tickets:seed-samples';

    protected $description = 'Create 20 realistic sample tickets and queue them for triage';

    public function handle(): int
    {
        $samples = require database_path('samples/tickets.php');

        foreach ($samples as $sample) {
            Ticket::create($sample);
        }

        $this->info('Created '.count($samples).' sample tickets. Run "php artisan queue:work" to triage them.');

        return self::SUCCESS;
    }
}
