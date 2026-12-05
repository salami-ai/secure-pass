<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Models\EstateActivityReport;
use App\Services\EstateActivityReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, EstateActivityReportService $reports): View
    {
        $estate = $this->managedEstate($request);
        $filters = $this->filters($request, $estate, soft: true);
        $payload = $reports->build($estate, $filters);

        $sharedReports = EstateActivityReport::query()
            ->where('estate_id', $estate->id)
            ->whereNotNull('share_token')
            ->latest('shared_at')
            ->limit(10)
            ->get();

        return view('app.reports.index', [
            'estate' => $estate,
            'filters' => $filters,
            'report' => $payload,
            'sharedReports' => $sharedReports,
            'securityFeesEnabled' => $estate->hasAddon('security_fees'),
        ]);
    }

    public function export(Request $request, EstateActivityReportService $reports): Response
    {
        $estate = $this->managedEstate($request);
        $filters = $this->filters($request, $estate, soft: false);
        $payload = $reports->forResidents($reports->build($estate, $filters));
        $pdf = $reports->toPdf($estate, $payload);
        $filename = str($estate->slug.'-activity-'.$filters['date_from'].'-to-'.$filters['date_to'])
            ->slug()
            ->append('.pdf')
            ->toString();

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function share(Request $request, EstateActivityReportService $reports): RedirectResponse
    {
        $estate = $this->managedEstate($request);
        $filters = $this->filters($request, $estate, soft: false);
        $payload = $reports->build($estate, $filters);
        $report = $reports->storeShared($estate, $request->user(), $payload);
        $url = route('reports.shared.show', $report->share_token);

        return redirect()
            ->route('app.reports.index', [
                'date_from' => $filters['date_from'],
                'date_to' => $filters['date_to'],
                'include_visitor_passes' => $filters['include_visitor_passes'] ? '1' : '0',
                'include_levy_payments' => $filters['include_levy_payments'] ? '1' : '0',
                'title' => $filters['title'],
            ])
            ->with('status', 'Share link ready. Visitor personal details are excluded from the resident link.')
            ->with('share_url', $url);
    }

    /**
     * @return array{title:string,date_from:string,date_to:string,include_visitor_passes:bool,include_levy_payments:bool}
     */
    private function filters(Request $request, Estate $estate, bool $soft): array
    {
        $defaults = [
            'title' => $estate->name.' activity report',
            'date_from' => now()->startOfMonth()->toDateString(),
            'date_to' => now()->toDateString(),
            'include_visitor_passes' => '1',
            'include_levy_payments' => $estate->hasAddon('security_fees') ? '1' : '0',
        ];

        $input = array_merge($defaults, $request->only([
            'title',
            'date_from',
            'date_to',
            'include_visitor_passes',
            'include_levy_payments',
        ]));

        $validator = validator($input, [
            'title' => ['required', 'string', 'max:160'],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'include_visitor_passes' => ['nullable'],
            'include_levy_payments' => ['nullable'],
        ]);

        if ($soft) {
            $validated = $validator->valid() + $defaults;
            if (! isset($validated['date_from']) || ! strtotime((string) $validated['date_from'])) {
                $validated['date_from'] = $defaults['date_from'];
            }
            if (! isset($validated['date_to']) || ! strtotime((string) $validated['date_to'])) {
                $validated['date_to'] = $defaults['date_to'];
            }
            if (Carbon::parse($validated['date_to'])->lt(Carbon::parse($validated['date_from']))) {
                $validated['date_to'] = $validated['date_from'];
            }
        } else {
            $validated = $validator->validate();
        }

        $includePasses = $this->truthy($validated['include_visitor_passes'] ?? false);
        $includeLevies = $estate->hasAddon('security_fees')
            && $this->truthy($validated['include_levy_payments'] ?? false);

        if (! $soft && ! $includePasses && ! $includeLevies) {
            throw ValidationException::withMessages([
                'include_visitor_passes' => 'Select at least one report section.',
            ]);
        }

        if ($soft && ! $includePasses && ! $includeLevies) {
            $includePasses = true;
        }

        return [
            'title' => (string) ($validated['title'] ?? $defaults['title']),
            'date_from' => Carbon::parse($validated['date_from'])->toDateString(),
            'date_to' => Carbon::parse($validated['date_to'])->toDateString(),
            'include_visitor_passes' => $includePasses,
            'include_levy_payments' => $includeLevies,
        ];
    }

    private function truthy(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
    }

    private function managedEstate(Request $request): Estate
    {
        $user = $request->user();
        abort_unless($user?->isEstateAdmin() && $user->estate_id, 403);

        return $user->estate;
    }
}
