<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AccessEvent;
use App\Models\Estate;
use App\Models\User;
use App\Models\VisitorPass;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VisitorPassController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $this->indexFilters($request);

        $passes = VisitorPass::query()
            ->with(['estate', 'host'])
            ->when($user->isResident(), fn ($query) => $query->where('host_user_id', $user->id))
            ->when(
                ! $user->isPlatformAdmin() && ! $user->isResident(),
                fn ($query) => $query->where('estate_id', $user->estate_id)
            )
            ->when(
                $user->isPlatformAdmin() && $request->filled('estate_id'),
                fn ($query) => $query->where('estate_id', $request->integer('estate_id'))
            )
            ->when($filters['date'], fn ($query) => $query->whereDate('scheduled_for', $filters['date']))
            ->when($filters['visitor'] !== '', function ($query) use ($filters, $user) {
                $visitor = $filters['visitor'];
                $query->where(function ($match) use ($visitor, $user) {
                    $match->where('visitor_name', 'like', '%'.$visitor.'%');

                    // Hosts may search their own guests by phone; gate/admin views do not expose phones.
                    if ($user->isResident()) {
                        $match->orWhere('visitor_phone', 'like', '%'.$visitor.'%');
                    }
                });
            })
            ->when($filters['host'] !== '', fn ($query) => $query->where('host_user_id', (int) $filters['host']))
            ->when($filters['gate'] !== '', function ($query) use ($filters) {
                $query->whereHas(
                    'accessEvents',
                    fn ($events) => $events->where('gate_name', $filters['gate'])
                );
            })
            ->when($filters['entry'] !== '', fn ($query) => $query->where('entry_method', $filters['entry']))
            ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']))
            ->latest('scheduled_for')
            ->paginate(12)
            ->withQueryString();

        $hosts = User::query()
            ->when(
                ! $user->isPlatformAdmin(),
                fn ($query) => $query->where('estate_id', $user->estate_id)
            )
            ->when($user->isResident(), fn ($query) => $query->whereKey($user->id))
            ->whereIn('role', ['resident', 'estate_admin'])
            ->orderBy('name')
            ->get(['id', 'name', 'unit_number']);

        $gates = AccessEvent::query()
            ->when(
                ! $user->isPlatformAdmin(),
                fn ($query) => $query->where('estate_id', $user->estate_id)
            )
            ->whereNotNull('gate_name')
            ->where('gate_name', '!=', '')
            ->distinct()
            ->orderBy('gate_name')
            ->pluck('gate_name');

        $guardGates = User::query()
            ->when(
                ! $user->isPlatformAdmin(),
                fn ($query) => $query->where('estate_id', $user->estate_id)
            )
            ->where('role', 'guard')
            ->whereNotNull('unit_number')
            ->where('unit_number', '!=', '')
            ->orderBy('unit_number')
            ->pluck('unit_number');

        $gates = $gates->merge($guardGates)->unique()->sort()->values();

        return view('app.passes.index', [
            'passes' => $passes,
            'filters' => $filters,
            'hosts' => $hosts,
            'gates' => $gates,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeCreate($request->user());

        return view('app.passes.create', $this->formData($request->user()));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeCreate($user);

        $validated = $this->validated($request, $user);

        if ($user->isResident()) {
            $validated['host_user_id'] = $user->id;
            $validated['estate_id'] = $user->estate_id;
            $validated['status'] = in_array($validated['status'] ?? 'approved', ['pending', 'approved'], true)
                ? ($validated['status'] ?? 'approved')
                : 'approved';
        }

        VisitorPass::create($validated);

        return redirect()->route('app.passes.index')->with('status', 'Visitor pass created.');
    }

    public function show(Request $request, VisitorPass $pass): View
    {
        $this->authorizeAccess($request, $pass);

        $pass->load(['estate', 'host', 'latestOtpVerification']);
        $pass->expireIfOverdue();
        $pass->refresh();

        return view('app.passes.show', compact('pass'));
    }

    public function edit(Request $request, VisitorPass $pass): View
    {
        $this->authorizeEdit($request, $pass);

        return view('app.passes.edit', array_merge(
            ['pass' => $pass],
            $this->formData($request->user(), $pass)
        ));
    }

    public function update(Request $request, VisitorPass $pass): RedirectResponse
    {
        $this->authorizeEdit($request, $pass);

        $user = $request->user();
        $validated = $this->validated($request, $user, $pass);

        if ($user->isResident()) {
            $validated['host_user_id'] = $user->id;
            $validated['estate_id'] = $user->estate_id;
            $validated['status'] = in_array($validated['status'] ?? $pass->status, ['pending', 'approved'], true)
                ? ($validated['status'] ?? $pass->status)
                : $pass->status;
        }

        $pass->update($validated);

        return redirect()->route('app.passes.show', $pass)->with('status', 'Visitor pass updated.');
    }

    public function destroy(Request $request, VisitorPass $pass): RedirectResponse
    {
        abort_unless($pass->canBeDeletedBy($request->user()), 403);

        $pass->delete();

        return redirect()->route('app.passes.index')->with('status', 'Visitor pass deleted.');
    }

    public function deny(Request $request, VisitorPass $pass): RedirectResponse
    {
        abort_unless($pass->canBeCancelledBy($request->user()), 403);
        abort_unless($pass->isOpenForHostChanges(), 422, 'This pass can no longer be cancelled.');

        $actor = $request->user();
        $reason = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ])['reason'] ?? null;

        $note = $reason
            ?: ($pass->isHost($actor) ? 'Cancelled by host.' : 'Denied by estate administration.');

        $pass->update([
            'status' => 'denied',
            'notes' => trim(($pass->notes ? $pass->notes."\n" : '').$note),
        ]);

        AccessEvent::create([
            'estate_id' => $pass->estate_id,
            'visitor_pass_id' => $pass->id,
            'gate_name' => $actor->unit_number ?: 'Admin',
            'event_type' => 'denied',
            'entry_method' => $pass->entry_method,
            'verified_by' => $actor->name,
            'event_time' => now(),
            'notes' => $note,
        ]);

        return back()->with('status', $pass->visitor_name.' pass has been cancelled.');
    }

    public function approve(Request $request, VisitorPass $pass): RedirectResponse
    {
        abort_unless($pass->canBeApprovedBy($request->user()), 403);

        $pass->update([
            'status' => 'approved',
        ]);

        AccessEvent::create([
            'estate_id' => $pass->estate_id,
            'visitor_pass_id' => $pass->id,
            'gate_name' => $request->user()->unit_number ?: 'Host',
            'event_type' => 'approved',
            'entry_method' => $pass->entry_method,
            'verified_by' => $request->user()->name,
            'event_time' => now(),
            'notes' => 'Approved by host for gate entry.',
        ]);

        return back()->with('status', $pass->visitor_name.' is approved for gate check-in.');
    }

    public function checkIn(Request $request, VisitorPass $pass): RedirectResponse
    {
        $this->authorizeGateAction($request, $pass);

        $pass->expireIfOverdue();
        $pass->refresh();

        abort_if(
            $pass->isCheckedIn(),
            422,
            'This visitor is already checked in. This pass cannot be used again for entry.'
        );

        abort_if(
            $pass->hasCompletedVisit(),
            422,
            $pass->checkInBlockReason() ?? 'This pass can no longer be used for entry.'
        );

        abort_unless(
            $pass->canBeCheckedIn(),
            422,
            $pass->checkInBlockReason() ?? 'This pass cannot be checked in.'
        );

        $pass->update([
            'status' => 'checked_in',
            'checked_in_at' => now(),
        ]);

        AccessEvent::create([
            'estate_id' => $pass->estate_id,
            'visitor_pass_id' => $pass->id,
            'gate_name' => $request->user()->unit_number ?: 'Main Gate',
            'event_type' => 'check_in',
            'entry_method' => $pass->entry_method,
            'verified_by' => $request->user()->name,
            'event_time' => now(),
            'notes' => 'Checked in by gate staff.',
        ]);

        return back()->with('status', $pass->visitor_name.' checked in.');
    }

    public function checkOut(Request $request, VisitorPass $pass): RedirectResponse
    {
        $this->authorizeGateAction($request, $pass);

        abort_unless($pass->status === 'checked_in', 422, 'This pass is not currently on site.');

        $pass->update([
            'status' => 'checked_out',
            'checked_out_at' => now(),
        ]);

        AccessEvent::create([
            'estate_id' => $pass->estate_id,
            'visitor_pass_id' => $pass->id,
            'gate_name' => $request->user()->unit_number ?: 'Main Gate',
            'event_type' => 'check_out',
            'entry_method' => $pass->entry_method,
            'verified_by' => $request->user()->name,
            'event_time' => now(),
            'notes' => 'Checked out by gate staff.',
        ]);

        return back()->with('status', $pass->visitor_name.' checked out.');
    }

    private function validated(Request $request, User $user, ?VisitorPass $pass = null): array
    {
        $allowedStatuses = $user->isPlatformAdmin()
            ? ['pending', 'approved', 'checked_in', 'checked_out', 'expired', 'denied']
            : ['pending', 'approved'];

        $data = $request->validate([
            'estate_id' => [
                Rule::requiredIf(fn () => $user->isPlatformAdmin()),
                'nullable',
                'exists:estates,id',
            ],
            'host_user_id' => [
                Rule::requiredIf(fn () => $user->isPlatformAdmin()),
                'nullable',
                'exists:users,id',
            ],
            'visitor_name' => ['required', 'string', 'max:120'],
            'visitor_phone' => ['required', 'string', 'max:40'],
            'visit_purpose' => ['required', 'string', 'max:180'],
            'entry_method' => ['required', 'in:walk_in,vehicle'],
            'vehicle_make' => ['nullable', 'required_if:entry_method,vehicle', 'string', 'max:80'],
            'vehicle_color' => ['nullable', 'required_if:entry_method,vehicle', 'string', 'max:40'],
            'plate_number' => ['nullable', 'required_if:entry_method,vehicle', 'string', 'max:40'],
            'status' => ['required', Rule::in($allowedStatuses)],
            'preferred_otp_channel' => ['nullable', 'in:whatsapp,whatsapp_share,sms'],
            'scheduled_for' => ['required', 'date'],
            'expires_at' => ['nullable', 'date', 'after:scheduled_for'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! $user->isPlatformAdmin()) {
            $data['estate_id'] = $user->estate_id;
        }

        if ($data['entry_method'] === 'walk_in') {
            $data['vehicle_make'] = null;
            $data['vehicle_color'] = null;
            $data['plate_number'] = null;
        }

        if (! empty($data['visitor_phone'])) {
            $data['visitor_phone'] = PhoneNumber::toE164($data['visitor_phone']) ?: $data['visitor_phone'];
        }

        return $data;
    }

    private function indexFilters(Request $request): array
    {
        $date = $request->query('date');

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = now()->toDateString();
        }

        $status = (string) $request->query('status', '');
        $entry = (string) $request->query('entry', '');

        return [
            'date' => $date,
            'visitor' => trim((string) $request->query('visitor', '')),
            'host' => (string) $request->query('host', ''),
            'gate' => trim((string) $request->query('gate', '')),
            'entry' => in_array($entry, ['walk_in', 'vehicle'], true) ? $entry : '',
            'status' => in_array($status, ['pending', 'approved', 'checked_in', 'checked_out', 'expired', 'denied'], true)
                ? $status
                : '',
        ];
    }

    private function formData(User $user, ?VisitorPass $pass = null): array
    {
        $estates = Estate::query()
            ->when(! $user->isPlatformAdmin(), fn ($query) => $query->whereKey($user->estate_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        $hosts = User::query()
            ->when(
                ! $user->isPlatformAdmin(),
                fn ($query) => $query->where('estate_id', $user->estate_id)
            )
            ->whereIn('role', ['resident', 'estate_admin'])
            ->orderBy('name')
            ->get(['id', 'name', 'unit_number', 'estate_id']);

        return compact('estates', 'hosts') + ['pass' => $pass];
    }

    private function authorizeCreate(?User $user): void
    {
        abort_unless($user && ($user->isResident() || $user->isPlatformAdmin()), 403);
    }

    private function authorizeGateAction(Request $request, VisitorPass $pass): void
    {
        $user = $request->user();

        abort_unless(
            $user && (
                $user->isPlatformAdmin()
                || ($user->isGuard() && (int) $user->estate_id === (int) $pass->estate_id)
            ),
            403
        );
    }

    private function authorizeAccess(Request $request, VisitorPass $pass): void
    {
        $user = $request->user();

        abort_unless(
            $user && (
                $user->isPlatformAdmin()
                || ($user->isResident() && $pass->isHost($user))
                || (($user->isGuard() || $user->isEstateAdmin()) && (int) $user->estate_id === (int) $pass->estate_id)
            ),
            403
        );
    }

    private function authorizeEdit(Request $request, VisitorPass $pass): void
    {
        abort_unless($pass->canBeEditedBy($request->user()), 403);
    }
}
