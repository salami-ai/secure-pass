<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\VisitorPass;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GatePassLookupController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isGuard() || $user->isPlatformAdmin(), 403);

        $code = preg_replace('/\D+/', '', (string) $request->string('otp_code'));
        $pass = null;

        if ($code !== '') {
            $pass = VisitorPass::query()
                ->with(['estate', 'host', 'latestOtpVerification'])
                ->where('otp_code', $code)
                ->when(
                    ! $user->isPlatformAdmin(),
                    fn ($query) => $query->where('estate_id', $user->estate_id)
                )
                ->first();

            if ($pass) {
                $pass->expireIfOverdue();
                $pass->refresh();
            }
        }

        return view('app.gate.lookup', [
            'otpCode' => $code,
            'pass' => $pass,
        ]);
    }
}
