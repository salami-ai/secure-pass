<?php

namespace App\Http\Controllers\App\Platform;

use App\Http\Controllers\Controller;
use App\Models\Estate;
use App\Models\User;
use App\Models\VisitorPass;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function __invoke(Request $request): View
    {
        $query = trim((string) $request->string('q'));

        $estates = collect();
        $users = collect();
        $passes = collect();

        if ($query !== '') {
            $estates = Estate::query()
                ->where(function ($builder) use ($query) {
                    $builder->where('name', 'like', "%{$query}%")
                        ->orWhere('contact_email', 'like', "%{$query}%")
                        ->orWhere('slug', 'like', "%{$query}%")
                        ->orWhere('city', 'like', "%{$query}%");
                })
                ->withCount(['users', 'visitorPasses'])
                ->limit(10)
                ->get();

            $users = User::query()
                ->with('estate')
                ->where(function ($builder) use ($query) {
                    $builder->where('name', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%")
                        ->orWhere('phone', 'like', "%{$query}%")
                        ->orWhere('unit_number', 'like', "%{$query}%");
                })
                ->limit(10)
                ->get();

            $passes = VisitorPass::query()
                ->with(['estate', 'host'])
                ->where(function ($builder) use ($query) {
                    $builder->where('visitor_name', 'like', "%{$query}%")
                        ->orWhere('visitor_phone', 'like', "%{$query}%")
                        ->orWhere('plate_number', 'like', "%{$query}%")
                        ->orWhere('otp_code', 'like', "%{$query}%");
                })
                ->latest()
                ->limit(10)
                ->get();
        }

        return view('app.platform.support', compact('query', 'estates', 'users', 'passes'));
    }
}
