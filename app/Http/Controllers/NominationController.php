<?php

namespace App\Http\Controllers;

use App\Models\ElectionNomination;
use App\Models\Estate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NominationController extends Controller
{
    public function create(Request $request): View
    {
        $estate = $this->resolveEstate($request);
        
        return view('nominations.create', [
            'estate' => $estate,
            'positions' => ElectionNomination::POSITIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $estate = $this->resolveEstate($request);
        
        $validated = $request->validate([
            'nominee_name' => ['required', 'string', 'max:120'],
            'nominee_unit' => ['required', 'string', 'max:60'],
            'nominee_contact' => ['required', 'string', 'max:120'],
            'position' => ['required', Rule::in(array_keys(ElectionNomination::POSITIONS))],
            'proposer_name' => ['required', 'string', 'max:120'],
            'proposer_unit' => ['required', 'string', 'max:60'],
            'seconder_name' => ['required', 'string', 'max:120'],
            'seconder_unit' => ['required', 'string', 'max:60'],
            'manifesto' => ['nullable', 'string', 'max:2000'],
        ]);

        $existing = ElectionNomination::query()
            ->where('estate_id', $estate->id)
            ->whereRaw('LOWER(nominee_name) = ?', [strtolower($validated['nominee_name'])])
            ->where('position', $validated['position'])
            ->first();

        if ($existing) {
            return back()
                ->withInput()
                ->withErrors(['nominee_name' => 'This person has already been nominated for this position.']);
        }

        ElectionNomination::create([
            ...$validated,
            'estate_id' => $estate->id,
        ]);

        return redirect()
            ->route('nominations.thanks', ['estate' => $estate->slug])
            ->with('status', 'Nomination submitted successfully! The Electoral Umpire will review it shortly.');
    }

    public function thanks(Request $request): View
    {
        $estate = $this->resolveEstate($request);
        
        return view('nominations.thanks', [
            'estate' => $estate,
        ]);
    }

    private function resolveEstate(Request $request): Estate
    {
        $slug = $request->route('estate') ?? $request->query('estate');
        
        if ($slug) {
            $estate = Estate::where('slug', $slug)->firstOrFail();
        } else {
            $estate = Estate::where('elections_enabled', true)->firstOrFail();
        }

        abort_unless($estate->hasAddon('elections'), 404, 'Elections not enabled for this estate.');

        return $estate;
    }
}
