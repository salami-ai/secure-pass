<?php

namespace App\Http\Controllers\App\Platform;

use App\Http\Controllers\Controller;
use App\Models\EstateAccessRequest;
use App\Models\User;
use App\Services\EstateAccessRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccessRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');

        if (! in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }

        $requests = EstateAccessRequest::query()
            ->with(['estate', 'reviewer'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'pending' => EstateAccessRequest::query()->where('status', 'pending')->count(),
            'approved' => EstateAccessRequest::query()->where('status', 'approved')->count(),
            'rejected' => EstateAccessRequest::query()->where('status', 'rejected')->count(),
        ];

        return view('app.platform.access-requests.index', [
            'requests' => $requests,
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    public function show(EstateAccessRequest $accessRequest): View
    {
        $accessRequest->load(['estate', 'estateAdmin', 'reviewer']);

        return view('app.platform.access-requests.show', [
            'accessRequest' => $accessRequest,
        ]);
    }

    public function approve(
        Request $request,
        EstateAccessRequest $accessRequest,
        EstateAccessRequestService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'subscription_plan' => ['required', Rule::in(['starter', 'growth', 'enterprise'])],
            'billing_interval' => ['required', Rule::in(['month', 'year'])],
            'max_units' => ['required', 'integer', 'min:1', 'max:100000'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (User::query()->where('email', $accessRequest->contact_email)->exists()) {
            return back()->with('error', 'A user with this email already exists. Update the request email or invite them manually.');
        }

        $service->approve($accessRequest, $request->user(), $validated);

        return redirect()
            ->route('app.platform.access-requests.show', $accessRequest)
            ->with('status', 'Access request approved. Estate created and admin invite queued.');
    }

    public function reject(
        Request $request,
        EstateAccessRequest $accessRequest,
        EstateAccessRequestService $service,
    ): RedirectResponse {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $service->reject($accessRequest, $request->user(), $validated['admin_notes'] ?? null);

        return redirect()
            ->route('app.platform.access-requests.show', $accessRequest)
            ->with('status', 'Access request rejected.');
    }
}
