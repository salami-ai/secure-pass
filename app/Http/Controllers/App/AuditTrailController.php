<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AccessEvent;
use App\Models\AuditLog;
use App\Models\Estate;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user?->canViewAuditTrail(), 403);

        $filters = $this->filters($request);

        $events = AccessEvent::query()
            ->with(['estate', 'visitorPass.host'])
            ->when(
                ! $user->isPlatformAdmin(),
                fn ($query) => $query->where('estate_id', $user->estate_id)
            )
            ->when(
                $user->isPlatformAdmin() && $filters['estate_id'] !== '',
                fn ($query) => $query->where('estate_id', (int) $filters['estate_id'])
            )
            ->when($filters['date'], fn ($query) => $query->whereDate('event_time', $filters['date']))
            ->when($filters['event_type'] !== '', fn ($query) => $query->where('event_type', $filters['event_type']))
            ->when($filters['gate'] !== '', fn ($query) => $query->where('gate_name', $filters['gate']))
            ->when($filters['visitor'] !== '', function ($query) use ($filters) {
                $visitor = $filters['visitor'];
                $query->whereHas('visitorPass', function ($passQuery) use ($visitor) {
                    $passQuery->where('visitor_name', 'like', '%'.$visitor.'%');
                });
            })
            ->when($filters['actor'] !== '', fn ($query) => $query->where('verified_by', 'like', '%'.$filters['actor'].'%'))
            ->latest('event_time')
            ->paginate(20)
            ->withQueryString();

        $estateQuery = AccessEvent::query()
            ->when(
                ! $user->isPlatformAdmin(),
                fn ($query) => $query->where('estate_id', $user->estate_id)
            );

        $gates = (clone $estateQuery)
            ->whereNotNull('gate_name')
            ->where('gate_name', '!=', '')
            ->distinct()
            ->orderBy('gate_name')
            ->pluck('gate_name');

        $eventTypes = (clone $estateQuery)
            ->whereNotNull('event_type')
            ->where('event_type', '!=', '')
            ->distinct()
            ->orderBy('event_type')
            ->pluck('event_type');

        $estates = $user->isPlatformAdmin()
            ? Estate::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        $accountLogs = AuditLog::query()
            ->with(['estate', 'actor'])
            ->when(
                ! $user->isPlatformAdmin(),
                fn ($query) => $query->where('estate_id', (int) $user->estate_id)
            )
            ->when(
                $user->isPlatformAdmin() && $filters['estate_id'] !== '',
                fn ($query) => $query->where('estate_id', (int) $filters['estate_id'])
            )
            ->when($filters['date'], fn ($query) => $query->whereDate('created_at', $filters['date']))
            ->when($filters['actor'] !== '', fn ($query) => $query->where('actor_name', 'like', '%'.$filters['actor'].'%'))
            ->latest()
            ->paginate(20, ['*'], 'account_page')
            ->withQueryString();

        return view('app.audit.index', [
            'events' => $events,
            'accountLogs' => $accountLogs,
            'filters' => $filters,
            'gates' => $gates,
            'eventTypes' => $eventTypes,
            'estates' => $estates,
        ]);
    }

    private function filters(Request $request): array
    {
        $date = $request->query('date');

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = now()->toDateString();
        }

        return [
            'date' => $date,
            'estate_id' => (string) $request->query('estate_id', ''),
            'event_type' => trim((string) $request->query('event_type', '')),
            'gate' => trim((string) $request->query('gate', '')),
            'visitor' => trim((string) $request->query('visitor', '')),
            'actor' => trim((string) $request->query('actor', '')),
        ];
    }
}
