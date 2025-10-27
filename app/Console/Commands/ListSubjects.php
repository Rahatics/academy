<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Subject;

class ListSubjects extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subjects:list {--json : Output as JSON}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Display all subjects (name, code) in insertion order';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $subjects = Subject::orderBy('id')->get(['id','name','code','is_active']);
        if ($this->option('json')) {
            $this->line(json_encode($subjects->toArray(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            return self::SUCCESS;
        }
        if ($subjects->isEmpty()) {
            $this->warn('No subjects found. Run: php artisan db:seed');
            return self::SUCCESS;
        }
        $this->table(['#','Name','Code','Active'], $subjects->map(fn($s)=>[$s->id,$s->name,$s->code,$s->is_active?'yes':'no'])->toArray());
        return self::SUCCESS;
    }
}
