<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PaymentReportService;
use Carbon\Carbon;

class PaymentsDailySummary extends Command
{
    protected $signature = 'payments:daily-summary {date? : Date (Y-m-d), defaults today}';
    protected $description = 'Show daily payments summary metrics';

    public function handle(PaymentReportService $svc): int
    {
        $dateInput = $this->argument('date') ?: now()->format('Y-m-d');
        try {
            $date = Carbon::parse($dateInput)->format('Y-m-d');
        } catch (\Throwable $e) {
            $this->error('Invalid date');
            return 1;
        }
        $summary = $svc->dailySummary($date);
        $this->line('Payments Summary for '.$summary['date']);
        $this->table(
            ['Metric','Value'],
            [
                ['Gross Collected', $summary['gross_collected']],
                ['Total Refunded', $summary['total_refunded']],
                ['Net Collected', $summary['net_collected']],
                ['Success Count', $summary['count_success']],
                ['Failed Count', $summary['count_failed']],
            ]
        );
        $this->line('Gateway Breakdown:');
        $gatewayRows = [];
        foreach ($summary['gateway_breakdown'] as $g => $row) {
            $gatewayRows[] = [$g, $row['count'], $row['gross']];
        }
        if ($gatewayRows) {
            $this->table(['Gateway','Count','Gross'], $gatewayRows);
        } else {
            $this->line('  (none)');
        }
        return 0;
    }
}
