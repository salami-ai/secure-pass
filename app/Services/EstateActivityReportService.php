<?php

namespace App\Services;

use App\Models\Estate;
use App\Models\EstateActivityReport;
use App\Models\SecurityFeePayment;
use App\Models\User;
use App\Models\VisitorPass;
use App\Support\BillingPlans;
use App\Support\ReportPdfBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EstateActivityReportService
{
    /**
     * @param  array{date_from:string,date_to:string,include_visitor_passes:bool,include_levy_payments:bool,title?:string}  $filters
     * @return array{
     *     title:string,
     *     date_from:Carbon,
     *     date_to:Carbon,
     *     include_visitor_passes:bool,
     *     include_levy_payments:bool,
     *     visitor_details_included:bool,
     *     summary:array<string,mixed>,
     *     visitor_passes:list<array<string,string>>,
     *     levy_payments:list<array<string,string>>
     * }
     */
    public function build(Estate $estate, array $filters): array
    {
        $from = Carbon::parse($filters['date_from'])->startOfDay();
        $to = Carbon::parse($filters['date_to'])->endOfDay();
        $includePasses = (bool) ($filters['include_visitor_passes'] ?? true);
        $includeLevies = (bool) ($filters['include_levy_payments'] ?? true);

        $passModels = $includePasses
            ? $this->visitorPassQuery($estate, $from, $to)->get()
            : collect();

        $visitorPasses = $includePasses
            ? $this->visitorPassRows($passModels)
            : [];

        $levyPayments = $includeLevies && $estate->hasAddon('security_fees')
            ? $this->levyPaymentRows($estate, $from, $to)
            : [];

        $levyTotal = collect($levyPayments)->sum(fn (array $row) => (int) ($row['amount_kobo'] ?? 0));

        $summary = [
            'visitor_pass_count' => $passModels->count(),
            'visitor_by_status' => $this->countByLabel($passModels, fn (VisitorPass $pass) => str($pass->status)->headline()->toString()),
            'visitor_by_entry' => $this->countByLabel($passModels, fn (VisitorPass $pass) => str($pass->entry_method)->headline()->toString()),
            'levy_payment_count' => count($levyPayments),
            'levy_total_kobo' => $levyTotal,
            'levy_total_label' => BillingPlans::formatAmount($levyTotal),
            'security_fees_available' => $estate->hasAddon('security_fees'),
        ];

        $title = filled($filters['title'] ?? null)
            ? (string) $filters['title']
            : $estate->name.' activity report';

        return [
            'title' => $title,
            'date_from' => $from->copy()->startOfDay(),
            'date_to' => $to->copy()->startOfDay(),
            'include_visitor_passes' => $includePasses,
            'include_levy_payments' => $includeLevies,
            'visitor_details_included' => $includePasses,
            'summary' => $summary,
            'visitor_passes' => $visitorPasses,
            'levy_payments' => array_map(function (array $row) {
                $copy = $row;
                unset($copy['amount_kobo']);

                return $copy;
            }, $levyPayments),
        ];
    }

    /**
     * Resident-facing copy: keep visitor aggregates only (no guest/host PII).
     *
     * @param  array<string,mixed>  $payload
     * @return array<string,mixed>
     */
    public function forResidents(array $payload): array
    {
        $payload['visitor_passes'] = [];
        $payload['visitor_details_included'] = false;

        return $payload;
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    public function storeShared(Estate $estate, User $creator, array $payload): EstateActivityReport
    {
        $payload = $this->forResidents($payload);

        $report = EstateActivityReport::create([
            'estate_id' => $estate->id,
            'created_by' => $creator->id,
            'title' => $payload['title'],
            'date_from' => $payload['date_from'],
            'date_to' => $payload['date_to'],
            'include_visitor_passes' => $payload['include_visitor_passes'],
            'include_levy_payments' => $payload['include_levy_payments'],
            'summary' => $payload['summary'],
            'snapshot' => [
                'visitor_details_included' => false,
                'visitor_passes' => [],
                'levy_payments' => $payload['levy_payments'],
            ],
        ]);

        $report->ensureShareToken();

        return $report->fresh();
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    public function toPdf(Estate $estate, array $payload): string
    {
        $period = $payload['date_from']->format('M j, Y').' - '.$payload['date_to']->format('M j, Y');
        $pdf = new ReportPdfBuilder(
            $this->ascii($payload['title']),
            $this->ascii($estate->name.' | '.$period),
        );

        $pdf->heading('Summary');
        $lines = [];
        if ($payload['include_visitor_passes']) {
            $lines[] = 'Visitor passes: '.$payload['summary']['visitor_pass_count'];
        }
        if ($payload['include_levy_payments']) {
            $lines[] = 'Levy payments: '.$payload['summary']['levy_payment_count'];
            $lines[] = 'Levy collected: '.$this->ascii((string) $payload['summary']['levy_total_label']);
        }
        $pdf->paragraph(implode('  |  ', $lines) ?: 'No sections selected.');

        if ($payload['include_visitor_passes']) {
            $pdf->heading('Visitor pass activity');
            $pdf->paragraph('Guest names and host details are omitted for privacy. Counts only.');
            $pdf->table(
                ['Status', 'Count'],
                $this->aggregateRows($payload['summary']['visitor_by_status'] ?? []),
                [2.0, 1.0],
            );
            $pdf->table(
                ['Entry method', 'Count'],
                $this->aggregateRows($payload['summary']['visitor_by_entry'] ?? []),
                [2.0, 1.0],
            );
        }

        if ($payload['include_levy_payments']) {
            $pdf->heading('Security levy payments');
            $pdf->table(
                ['Paid', 'Resident', 'Period', 'Amount', 'Method'],
                collect($payload['levy_payments'])->map(fn (array $row) => [
                    $this->ascii($row['paid_at']),
                    $this->ascii($row['resident']),
                    $this->ascii($row['period']),
                    $this->ascii($row['amount']),
                    $this->ascii($row['method']),
                ])->all(),
                [1.2, 1.6, 1.2, 1.1, 1.1],
            );
        }

        $pdf->paragraph('Generated '.$this->ascii(now()->format('M j, Y g:i A')).' via Secure Pass.');

        return $pdf->render();
    }

    private function visitorPassQuery(Estate $estate, Carbon $from, Carbon $to)
    {
        return VisitorPass::query()
            ->with('host:id,name,unit_number')
            ->where('estate_id', $estate->id)
            ->whereBetween('created_at', [$from, $to])
            ->latest('created_at');
    }

    /**
     * @param  Collection<int, VisitorPass>  $passes
     * @return list<array<string,string>>
     */
    private function visitorPassRows(Collection $passes): array
    {
        return $passes
            ->map(fn (VisitorPass $pass) => [
                'date' => $pass->created_at?->format('M j, Y') ?? '—',
                'visitor' => $pass->visitor_name,
                'host' => trim(($pass->host?->name ?? '—').($pass->host?->unit_number ? ' ('.$pass->host->unit_number.')' : '')),
                'status' => str($pass->status)->headline()->toString(),
                'purpose' => $pass->visit_purpose ?: '—',
            ])
            ->all();
    }

    /**
     * @param  Collection<int, VisitorPass>  $passes
     * @param  callable(VisitorPass): string  $label
     * @return array<string,int>
     */
    private function countByLabel(Collection $passes, callable $label): array
    {
        return $passes
            ->groupBy($label)
            ->map->count()
            ->sortKeys()
            ->all();
    }

    /**
     * @param  array<string,int>  $counts
     * @return list<list<string>>
     */
    private function aggregateRows(array $counts): array
    {
        if ($counts === []) {
            return [['None', '0']];
        }

        return collect($counts)
            ->map(fn (int $count, string $label) => [$this->ascii($label), (string) $count])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string,mixed>>
     */
    private function levyPaymentRows(Estate $estate, Carbon $from, Carbon $to): array
    {
        return SecurityFeePayment::query()
            ->with(['charge.resident:id,name,unit_number'])
            ->where('estate_id', $estate->id)
            ->where('status', 'success')
            ->where(function ($query) use ($from, $to) {
                $query->whereBetween('paid_at', [$from, $to])
                    ->orWhere(function ($fallback) use ($from, $to) {
                        $fallback->whereNull('paid_at')
                            ->whereBetween('created_at', [$from, $to]);
                    });
            })
            ->latest('paid_at')
            ->latest('id')
            ->get()
            ->map(function (SecurityFeePayment $payment) {
                $resident = $payment->charge?->resident;

                return [
                    'paid_at' => ($payment->paid_at ?? $payment->created_at)?->format('M j, Y') ?? '—',
                    'resident' => trim(($resident?->name ?? '—').($resident?->unit_number ? ' ('.$resident->unit_number.')' : '')),
                    'period' => $payment->charge?->periodLabel() ?? '—',
                    'amount' => BillingPlans::formatAmount((int) $payment->amount, $payment->currency),
                    'amount_kobo' => (int) $payment->amount,
                    'method' => str($payment->method ?: 'other')->headline()->toString(),
                ];
            })
            ->all();
    }

    private function ascii(string $value): string
    {
        $value = str_replace(
            ['₦', '–', '—', '−', '…', '·', '•', '’', '‘', '“', '”', ' '],
            ['NGN ', '-', '-', '-', '...', '|', '-', "'", "'", '"', '"', ' '],
            $value,
        );

        // Helvetica Type1 in the PDF builder only supports basic ASCII.
        return preg_replace('/[^\x20-\x7E]/', '', $value) ?? $value;
    }
}
