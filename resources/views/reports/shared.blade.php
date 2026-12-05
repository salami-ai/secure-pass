<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ $report->title }} — {{ $estate->name }}</title>
        @include('partials.theme-boot')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        @include('partials.theme-toggle')
        <div class="app-shell mx-auto flex min-h-screen max-w-4xl flex-col px-4 pb-10 pt-6">
            <header class="mb-6 flex flex-wrap items-start justify-between gap-3 pr-28">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.24em] text-brand-100/80">Secure Pass</p>
                    <h1 class="section-heading mt-2 text-2xl">{{ $report->title }}</h1>
                    <p class="mt-1 text-sm text-slate-400">{{ $estate->name }} · {{ $report->periodLabel() }}</p>
                </div>
                <a href="{{ route('reports.shared.pdf', $report->share_token) }}" class="btn-primary">Download PDF</a>
            </header>

            <section class="admin-stats mb-6">
                @if ($report->include_visitor_passes)
                    <article class="metric-tile">
                        <p class="metric-tile__label">Visitor passes</p>
                        <p class="metric-tile__value">{{ $summary['visitor_pass_count'] ?? 0 }}</p>
                    </article>
                @endif
                @if ($report->include_levy_payments)
                    <article class="metric-tile">
                        <p class="metric-tile__label">Levy payments</p>
                        <p class="metric-tile__value">{{ $summary['levy_payment_count'] ?? 0 }}</p>
                    </article>
                    <article class="metric-tile">
                        <p class="metric-tile__label">Levy collected</p>
                        <p class="metric-tile__value">{{ $summary['levy_total_label'] ?? '—' }}</p>
                    </article>
                @endif
            </section>

            @if ($report->include_visitor_passes)
                <div class="glass-card mb-6 p-5">
                    <h2 class="section-heading mb-2">Visitor pass activity</h2>
                    <p class="mb-4 text-sm text-slate-400">Guest names and host details are omitted for privacy. Counts only.</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Status</th>
                                        <th>Count</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse (($summary['visitor_by_status'] ?? []) as $status => $count)
                                        <tr>
                                            <td>{{ $status }}</td>
                                            <td>{{ $count }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="2">No visitor passes in this period.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="admin-table-wrap">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>Entry method</th>
                                        <th>Count</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse (($summary['visitor_by_entry'] ?? []) as $method => $count)
                                        <tr>
                                            <td>{{ $method }}</td>
                                            <td>{{ $count }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="2">No visitor passes in this period.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if ($report->include_levy_payments)
                <div class="glass-card mb-6 p-5">
                    <h2 class="section-heading mb-3">Security levy payments</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Paid</th>
                                    <th>Resident</th>
                                    <th>Period</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($levyPayments as $row)
                                    <tr>
                                        <td>{{ $row['paid_at'] }}</td>
                                        <td>{{ $row['resident'] }}</td>
                                        <td>{{ $row['period'] }}</td>
                                        <td>{{ $row['amount'] }}</td>
                                        <td>{{ $row['method'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5">No successful levy payments in this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <p class="text-xs text-slate-500">Shared by estate admin · Snapshot frozen when the link was created · Visitor personal details excluded.</p>
        </div>
    </body>
</html>
