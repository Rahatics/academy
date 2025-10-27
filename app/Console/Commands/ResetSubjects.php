<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Schema;
use App\Models\Subject;

class ResetSubjects extends Command
{
    protected $signature = 'subjects:reset {--force : Run even in production environment}';
    protected $description = 'Truncate subjects table then reseed canonical subject list (কিরাত, গান, অভিনয়, আবৃত্তি ও উপস্থাপনা)';

    public function handle(): int
    {
        if (App::environment('production') && !$this->option('force')) {
            $this->error('Refusing to reset subjects in production without --force');
            return self::FAILURE;
        }

        if (!$this->confirm('This will DELETE all existing subjects and reseed canonical four. Continue?')) {
            $this->info('Aborted.');
            return self::SUCCESS;
        }

        $this->info('Truncating subjects table...');
        Schema::disableForeignKeyConstraints();
        Subject::query()->truncate();
        Schema::enableForeignKeyConstraints();

        $this->call(\Database\Seeders\SubjectSeeder::class);
        $this->info('Reseed complete. Current subjects:');
        $this->call(ListSubjects::class);
        return self::SUCCESS;
    }
}
