@extends('layouts.admin')

@section('title', 'Reports — Secure Pass')
@section('heading', 'Activity reports')

@section('content')
    <p class="mb-4 text-sm text-slate-400">
        Preview visitor pass details here if needed. Exported and shared PDFs match the resident WhatsApp view: summary counts plus levy payments, with no guest or host names.
    </p>

    @if ($errors->any())
        <div class="mb-4 rounded-2xl border border-rose-400/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-100">
            {{ $errors->first() }}
        </div>
    @endif

    @if (session('share_url'))
        <div class="admin-notice mb-4" role="status">
            <p class="admin-notice__title">Share link ready</p>
            <p class="admin-notice__body break-all">{{ session('share_url') }}</p>
            <div class="admin-notice__actions">
                <button type="button" class="btn-secondary" data-copy-share-url data-url="{{ session('share_url') }}">Copy link</button>
                <x-action
                    type="share"
                    class="btn-primary"
                    label="Share on WhatsApp"
                    target="_blank"
                    rel="noopener"
                    :href="'https://wa.me/?text='.urlencode('Estate activity report for '.$estate->name.': '.session('share_url'))"
                />
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('app.reports.index') }}" class="glass-card mb-4 p-4 contact-form admin-filters admin-filters--reports" id="report-filters">
        @csrf
        <label class="admin-filters__grow">
            <span>Title</span>
            <input type="text" name="title" value="{{ $filters['title'] }}" maxlength="160">
        </label>
        <label class="admin-filters__date">
            <span>From</span>
            <input type="date" name="date_from" value="{{ $filters['date_from'] }}" required>
        </label>
        <label class="admin-filters__date">
            <span>To</span>
            <input type="date" name="date_to" value="{{ $filters['date_to'] }}" required>
        </label>
        <div class="admin-filters__sections">
            <span>Sections</span>
            <div class="admin-check-row">
                <input type="hidden" name="include_visitor_passes" value="0">
                <label class="inline-check">
                    <input type="checkbox" name="include_visitor_passes" value="1" @checked($filters['include_visitor_passes'])>
                    <span>Visitor passes</span>
                </label>
                @if ($securityFeesEnabled)
                    <input type="hidden" name="include_levy_payments" value="0">
                    <label class="inline-check">
                        <input type="checkbox" name="include_levy_payments" value="1" @checked($filters['include_levy_payments'])>
                        <span>Levy payments</span>
                    </label>
                @else
                    <input type="hidden" name="include_levy_payments" value="0">
                @endif
            </div>
        </div>
        <div class="admin-filters__actions">
            <button type="submit" class="btn-primary">Preview</button>
            <a href="{{ route('app.reports.export', request()->query()) }}" class="btn-secondary" id="report-export-link">Export PDF</a>
            <x-action type="share" as="button" class="btn-secondary" label="Share with residents" formaction="{{ route('app.reports.share') }}" formmethod="POST" />
        </div>
    </form>

    <section class="admin-stats mb-6">
        @if ($filters['include_visitor_passes'])
            <article class="metric-tile">
                <p class="metric-tile__label">Visitor passes</p>
                <p class="metric-tile__value">{{ $report['summary']['visitor_pass_count'] }}</p>
            </article>
        @endif
        @if ($filters['include_levy_payments'])
            <article class="metric-tile">
                <p class="metric-tile__label">Levy payments</p>
                <p class="metric-tile__value">{{ $report['summary']['levy_payment_count'] }}</p>
            </article>
            <article class="metric-tile">
                <p class="metric-tile__label">Levy collected</p>
                <p class="metric-tile__value">{{ $report['summary']['levy_total_label'] }}</p>
            </article>
        @endif
    </section>

    @if ($filters['include_visitor_passes'])
        <div class="glass-card mb-6 p-5">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="section-heading">Visitor passes</h2>
                    <p class="mt-1 text-sm text-slate-400">Admin preview only — PDFs and resident share links use counts, not guest or host names.</p>
                </div>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Visitor</th>
                            <th>Host</th>
                            <th>Status</th>
                            <th>Purpose</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report['visitor_passes'] as $row)
                            <tr>
                                <td>{{ $row['date'] }}</td>
                                <td>{{ $row['visitor'] }}</td>
                                <td>{{ $row['host'] }}</td>
                                <td>{{ $row['status'] }}</td>
                                <td>{{ $row['purpose'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No visitor passes in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($filters['include_levy_payments'])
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
                        @forelse ($report['levy_payments'] as $row)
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

    <div class="glass-card p-5">
        <h2 class="section-heading mb-3">Recently shared</h2>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Period</th>
                        <th>Shared</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sharedReports as $shared)
                        <tr>
                            <td>{{ $shared->title }}</td>
                            <td>{{ $shared->periodLabel() }}</td>
                            <td>{{ $shared->shared_at?->format('M j, Y g:i A') }}</td>
                            <td class="admin-actions">
                                <x-action type="view" :href="route('reports.shared.show', $shared->share_token)" target="_blank" rel="noopener" />
                                <a href="{{ route('reports.shared.pdf', $shared->share_token) }}" title="Download PDF" aria-label="Download PDF">PDF</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No shared reports yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (() => {
            const form = document.getElementById('report-filters');
            const exportLink = document.getElementById('report-export-link');
            if (form && exportLink) {
                const syncExport = () => {
                    const params = new URLSearchParams(new FormData(form));
                    exportLink.href = @json(route('app.reports.export')) + '?' + params.toString();
                };
                form.addEventListener('change', syncExport);
                form.addEventListener('input', syncExport);
                syncExport();
            }

            document.querySelectorAll('[data-copy-share-url]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const url = button.getAttribute('data-url');
                    if (!url) return;
                    try {
                        await navigator.clipboard.writeText(url);
                        button.textContent = 'Copied';
                        setTimeout(() => { button.textContent = 'Copy link'; }, 1600);
                    } catch (e) {
                        window.prompt('Copy this link', url);
                    }
                });
            });
        })();
    </script>
@endsection
