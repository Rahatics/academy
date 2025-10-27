<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Application;
use Illuminate\Support\Facades\DB;

class PurgeExpiredUnpaidApplications extends Command
{
    protected $signature = 'applications:purge-expired {--dry-run : Show count only without deleting}';
    protected $description = 'Delete applications whose payment window expired without payment.';

    public function handle(): int
    {
        $now = now();
        $query = Application::query()
            ->whereIn('payment_status', ['pending_unpaid','pending'])
            ->whereNotNull('payment_due_at')
            ->where('payment_due_at', '<', $now);

        $count = $query->count();
        if($this->option('dry-run')) {
            $this->info("Would purge {$count} expired unpaid applications.");
            return Command::SUCCESS;
        }

        if($count === 0) {
            $this->info('No expired unpaid applications found.');
            return Command::SUCCESS;
        }

        // Delete in chunks for memory safety
        $deleted = 0;
        $query->chunkById(200, function($chunk) use (&$deleted) {
            $ids = $chunk->pluck('id');
            Application::whereIn('id', $ids)->delete();
            $deleted += $ids->count();
        });
        $this->info("Purged {$deleted} expired unpaid applications.");
        return Command::SUCCESS;
    }
}
