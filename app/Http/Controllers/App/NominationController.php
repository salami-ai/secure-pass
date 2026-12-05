<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\ElectionNomination;
use App\Models\Estate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NominationController extends Controller
{
    public function index(Request $request): View
    {
        $estate = $this->managedEstate($request);
        
        $nominations = ElectionNomination::query()
            ->where('estate_id', $estate->id)
            ->latest()
            ->paginate(20);

        $stats = [
            'total' => ElectionNomination::where('estate_id', $estate->id)->count(),
            'pending' => ElectionNomination::where('estate_id', $estate->id)->where('status', 'pending')->count(),
            'accepted' => ElectionNomination::where('estate_id', $estate->id)->where('status', 'accepted')->count(),
            'rejected' => ElectionNomination::where('estate_id', $estate->id)->where('status', 'rejected')->count(),
        ];

        return view('app.nominations.index', [
            'estate' => $estate,
            'nominations' => $nominations,
            'stats' => $stats,
            'positions' => ElectionNomination::POSITIONS,
        ]);
    }

    public function show(Request $request, ElectionNomination $nomination): View
    {
        $estate = $this->managedEstate($request);
        abort_unless((int) $nomination->estate_id === (int) $estate->id, 403);

        return view('app.nominations.show', [
            'estate' => $estate,
            'nomination' => $nomination,
        ]);
    }

    public function accept(Request $request, ElectionNomination $nomination): RedirectResponse
    {
        $estate = $this->managedEstate($request);
        abort_unless((int) $nomination->estate_id === (int) $estate->id, 403);
        abort_unless($nomination->isPending(), 422, 'This nomination has already been reviewed.');

        $nomination->accept($request->user());

        return back()->with('status', 'Nomination accepted: '.$nomination->nominee_name.' for '.$nomination->positionLabel());
    }

    public function reject(Request $request, ElectionNomination $nomination): RedirectResponse
    {
        $estate = $this->managedEstate($request);
        abort_unless((int) $nomination->estate_id === (int) $estate->id, 403);
        abort_unless($nomination->isPending(), 422, 'This nomination has already been reviewed.');

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $nomination->reject($request->user(), $validated['rejection_reason'] ?? null);

        return back()->with('status', 'Nomination rejected: '.$nomination->nominee_name);
    }

    private function managedEstate(Request $request): Estate
    {
        $user = $request->user();
        abort_unless($user?->isEstateAdmin() && $user->estate_id, 403);

        return $user->estate;
    }
}
