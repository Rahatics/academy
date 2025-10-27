<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PaymentReportService
{
    /**
     * Return daily summary for a given date (Y-m-d string or Carbon)
     * Metrics:
     *  - gross_collected: sum of amount for success/executed
     *  - net_collected: gross - total_refunded
     *  - total_refunded: sum of refunded_amount
     *  - count_success: count success/executed
     *  - count_failed
     *  - gateway_breakdown: per gateway gross + count
     */
    public function dailySummary($date): array
    {
        $day = $date instanceof Carbon ? $date->format('Y-m-d') : (string)$date;

        $payments = Payment::whereDate('created_at', $day)->get();

        $isRevenue = fn($p) => in_array($p->status, ['success','executed']);

        $gross = 0.0; $net = 0.0; $refunded = 0.0; $countSuccess = 0; $countFailed = 0;
        $gateway = [];
        foreach ($payments as $p) {
            if ($isRevenue($p)) {
                $gross += (float)$p->amount;
                $countSuccess++;
                $refAmt = (float)($p->refunded_amount ?? 0);
                $refunded += $refAmt;
            }
            if ($p->status === 'failed') {
                $countFailed++;
            }
            if (!isset($gateway[$p->gateway])) {
                $gateway[$p->gateway] = [
                    'gross' => 0.0,
                    'count' => 0,
                ];
            }
            if ($isRevenue($p)) {
                $gateway[$p->gateway]['gross'] += (float)$p->amount;
                $gateway[$p->gateway]['count']++;
            }
        }
        $net = $gross - $refunded;
        return [
            'date' => $day,
            'gross_collected' => round($gross,2),
            'total_refunded' => round($refunded,2),
            'net_collected' => round($net,2),
            'count_success' => $countSuccess,
            'count_failed' => $countFailed,
            'gateway_breakdown' => $gateway,
        ];
    }

    /**
     * Export payments to CSV (string) based on filters.
     * Filters: status, gateway, from, to (dates Y-m-d)
     */
    public function exportCsv(array $filters = []): string
    {
        $query = Payment::query()->with('application');
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['gateway'])) {
            $query->where('gateway', $filters['gateway']);
        }
        if (!empty($filters['from'])) {
            $query->whereDate('created_at','>=',$filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('created_at','<=',$filters['to']);
        }
        $payments = $query->orderBy('id')->get();

        $header = [
            'id','application_id','gateway','status','amount','currency','refunded_amount','net_amount','transaction_id','payment_id','invoice','executed_at','created_at'
        ];
        $rows = [];
        foreach ($payments as $p) {
            $refunded = (float)($p->refunded_amount ?? 0);
            $rows[] = [
                $p->id,
                $p->application_id,
                $p->gateway,
                $p->status,
                $p->amount,
                $p->currency,
                $refunded,
                $p->amount !== null ? ((float)$p->amount - $refunded) : null,
                $p->transaction_id,
                $p->payment_id,
                optional($p->application)->internal_invoice,
                optional($p->executed_at)->toDateTimeString(),
                $p->created_at->toDateTimeString(),
            ];
        }
        $fh = fopen('php://temp','r+');
        fputcsv($fh,$header);
        foreach ($rows as $r) { fputcsv($fh,$r); }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);
        return $csv;
    }
}
