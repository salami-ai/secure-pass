<?php

use App\Http\Controllers\App\AuditTrailController;
use App\Http\Controllers\App\BillingController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\App\ElectionController;
use App\Http\Controllers\App\EstateController;
use App\Http\Controllers\App\GatePassLookupController;
use App\Http\Controllers\App\Platform\AccessRequestController as PlatformAccessRequestController;
use App\Http\Controllers\App\Platform\ActivityController as PlatformActivityController;
use App\Http\Controllers\App\Platform\OverviewController as PlatformOverviewController;
use App\Http\Controllers\App\Platform\SubscriptionController as PlatformSubscriptionController;
use App\Http\Controllers\App\Platform\SupportController as PlatformSupportController;
use App\Http\Controllers\App\OnboardingController;
use App\Http\Controllers\App\ProfileController;
use App\Http\Controllers\App\ReportController;
use App\Http\Controllers\App\SecurityFeeController;
use App\Http\Controllers\App\SmsCampaignController;
use App\Http\Controllers\App\UserController;
use App\Http\Controllers\App\VisitorPassController as AppVisitorPassController;
use App\Http\Controllers\SharedReportController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\Resident\ElectionController as ResidentElectionController;
use App\Http\Controllers\Resident\SecurityFeeController as ResidentSecurityFeeController;
use App\Http\Controllers\Resident\VisitorPassController as ResidentVisitorPassController;
use App\Http\Controllers\NominationController;
use App\Http\Controllers\App\NominationController as AppNominationController;
use App\Http\Controllers\App\ElectionVoterController;
use App\Http\Controllers\CandidatePhotoController;
use App\Http\Controllers\PublicElectionVoteController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// TEMPORARY: one-time shared-hosting migrate. Delete this route after it succeeds.
Route::get('/run-migrations-5cf0f5e8be1330ad19b9fe6ef5e35ab24cc9e262cac63fdf', function () {
    try {
        $exitCode = Artisan::call('migrate', ['--force' => true]);
        $output = trim(Artisan::output());
        $body = $exitCode === 0
            ? "Migrations completed.\n\n".$output."\n\nDelete this route from routes/web.php now.\n"
            : "Migration command failed (exit {$exitCode}).\n\n".$output."\n";

        return response($body, $exitCode === 0 ? 200 : 500, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    } catch (Throwable $e) {
        return response(
            "Migration failed: ".$e::class.": ".$e->getMessage()."\n",
            500,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }
})->withoutMiddleware('web');

// TEMPORARY: one-time shared-hosting cache clear. Delete this route after it succeeds.
Route::get('/clear-cache-aca4a822668bea77a7f9299a9e7a1a5f1a00c282c8d4dc3b', function () {
    try {
        $lines = [];

        foreach (['cache:clear', 'config:clear'] as $command) {
            $exitCode = Artisan::call($command);
            $output = trim(Artisan::output());
            $lines[] = '$ '.$command."\n".$output;

            if ($exitCode !== 0) {
                return response(
                    "Command failed: {$command} (exit {$exitCode}).\n\n".implode("\n\n", $lines)."\n",
                    500,
                    ['Content-Type' => 'text/plain; charset=UTF-8']
                );
            }
        }

        return response(
            "Cache and config cleared.\n\n".implode("\n\n", $lines)."\n\nDelete this route from routes/web.php now.\n",
            200,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    } catch (Throwable $e) {
        return response(
            "Cache clear failed: ".$e::class.": ".$e->getMessage()."\n",
            500,
            ['Content-Type' => 'text/plain; charset=UTF-8']
        );
    }
})->withoutMiddleware('web');

Route::get('/', [MarketingController::class, 'home'])->name('home');
Route::get('/features', [MarketingController::class, 'features'])->name('features');
Route::get('/pricing', [MarketingController::class, 'pricing'])->name('pricing');
Route::get('/contact', [MarketingController::class, 'contact'])->name('contact');
Route::post('/contact', [MarketingController::class, 'submitContact'])->name('contact.submit');
Route::get('/terms', [MarketingController::class, 'terms'])->name('terms');
Route::get('/privacy', [MarketingController::class, 'privacy'])->name('privacy');
Route::get('/demo', DemoController::class)->name('demo');

Route::get('/candidate-photos/{file}', [CandidatePhotoController::class, 'show'])
    ->where('file', '[a-f0-9]{32}\.(jpg|png|webp)')
    ->name('elections.candidate-photo');

Route::get('/vote/{token}', [PublicElectionVoteController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('elections.public.show');
Route::post('/vote/{token}/email', [PublicElectionVoteController::class, 'requestCode'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('elections.public.email');
Route::post('/vote/{token}/verify', [PublicElectionVoteController::class, 'verify'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('elections.public.verify');
Route::post('/vote/{token}/cast', [PublicElectionVoteController::class, 'cast'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('elections.public.cast');
Route::match(['get', 'post'], '/vote/{token}/leave', [PublicElectionVoteController::class, 'signOut'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('elections.public.sign-out');
Route::get('/vote/{token}/results/print', [PublicElectionVoteController::class, 'printResults'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('elections.public.results.print');
Route::get('/vote/{token}/results', [PublicElectionVoteController::class, 'results'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('elections.public.results');
Route::get('/vote/{token}/receipts', [PublicElectionVoteController::class, 'receipts'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('elections.public.receipts');
Route::post('/vote/{token}/receipts', [PublicElectionVoteController::class, 'checkReceipt'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->name('elections.public.receipts.check');

Route::get('/nominate/{estate?}', [NominationController::class, 'create'])->name('nominations.create');
Route::post('/nominate/{estate}', [NominationController::class, 'store'])->name('nominations.store');
Route::get('/nominate/{estate}/thanks', [NominationController::class, 'thanks'])->name('nominations.thanks');

Route::get('/billing/callback', [BillingController::class, 'callback'])->name('billing.callback');
Route::get('/fees/callback', [ResidentSecurityFeeController::class, 'callback'])->name('fees.callback');
Route::post('/webhooks/paystack', PaystackWebhookController::class)->name('webhooks.paystack');

Route::get('/shared/reports/{token}', [SharedReportController::class, 'show'])->name('reports.shared.show');
Route::get('/shared/reports/{token}/pdf', [SharedReportController::class, 'pdf'])->name('reports.shared.pdf');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:3,1');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:3,1');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->prefix('app')->name('app.')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/billing', [BillingController::class, 'show'])->name('billing.show');
    Route::post('/billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');

    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding/estate', [OnboardingController::class, 'saveEstate'])->name('onboarding.estate');
    Route::post('/onboarding/gates', [OnboardingController::class, 'saveGates'])->name('onboarding.gates');
    Route::post('/onboarding/team', [OnboardingController::class, 'saveTeam'])->name('onboarding.team');
    Route::post('/onboarding/complete', [OnboardingController::class, 'complete'])->name('onboarding.complete');

    Route::middleware('platform')->prefix('platform')->name('platform.')->group(function () {
        Route::get('/', PlatformOverviewController::class)->name('overview');
        Route::get('/subscriptions', [PlatformSubscriptionController::class, 'index'])->name('subscriptions');
        Route::put('/subscriptions/{estate}', [PlatformSubscriptionController::class, 'update'])->name('subscriptions.update');
        Route::get('/activity', PlatformActivityController::class)->name('activity');
        Route::get('/access-requests', [PlatformAccessRequestController::class, 'index'])->name('access-requests.index');
        Route::get('/access-requests/{accessRequest}', [PlatformAccessRequestController::class, 'show'])->name('access-requests.show');
        Route::post('/access-requests/{accessRequest}/approve', [PlatformAccessRequestController::class, 'approve'])->name('access-requests.approve');
        Route::post('/access-requests/{accessRequest}/reject', [PlatformAccessRequestController::class, 'reject'])->name('access-requests.reject');
        Route::get('/support', PlatformSupportController::class)->name('support');
    });

    Route::middleware(['estate.subscription', 'estate.onboarding'])->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::resource('estates', EstateController::class);
        Route::resource('users', UserController::class);
        Route::post('/users/{user}/resend-invitation', [UserController::class, 'resendInvitation'])
            ->name('users.resend-invitation');
        Route::resource('passes', AppVisitorPassController::class);
        Route::post('/passes/{pass}/check-in', [AppVisitorPassController::class, 'checkIn'])->name('passes.check-in');
        Route::post('/passes/{pass}/check-out', [AppVisitorPassController::class, 'checkOut'])->name('passes.check-out');
        Route::post('/passes/{pass}/approve', [AppVisitorPassController::class, 'approve'])->name('passes.approve');
        Route::post('/passes/{pass}/deny', [AppVisitorPassController::class, 'deny'])->name('passes.deny');
        Route::match(['get', 'post'], '/gate/lookup', GatePassLookupController::class)->name('gate.lookup');
        Route::get('/audit', AuditTrailController::class)->name('audit.index');

        Route::middleware('estate.addon:elections')->group(function () {
            Route::get('/elections', [ElectionController::class, 'index'])->name('elections.index');
            Route::get('/elections/create', [ElectionController::class, 'create'])->name('elections.create');
            Route::post('/elections', [ElectionController::class, 'store'])->name('elections.store');
            Route::get('/elections/{election}', [ElectionController::class, 'show'])->name('elections.show');
            Route::post('/elections/{election}/open', [ElectionController::class, 'open'])->name('elections.open');
            Route::post('/elections/{election}/close', [ElectionController::class, 'close'])->name('elections.close');
            Route::post('/elections/{election}/candidates', [ElectionController::class, 'storeCandidate'])->name('elections.candidates.store');
            Route::delete('/elections/{election}/candidates/{candidate}', [ElectionController::class, 'destroyCandidate'])->name('elections.candidates.destroy');
            Route::post('/elections/{election}/candidates/{candidate}/photo', [ElectionController::class, 'updateCandidatePhoto'])->name('elections.candidates.photo.update');
            Route::delete('/elections/{election}/candidates/{candidate}/photo', [ElectionController::class, 'destroyCandidatePhoto'])->name('elections.candidates.photo.destroy');
            Route::post('/elections/{election}/vote-link', [ElectionVoterController::class, 'updateLink'])->name('elections.vote-link');
            Route::post('/elections/{election}/voters', [ElectionVoterController::class, 'store'])->name('elections.voters.store');
            Route::delete('/elections/{election}/voters/{voter}', [ElectionVoterController::class, 'destroy'])->name('elections.voters.destroy');

            Route::get('/nominations', [AppNominationController::class, 'index'])->name('nominations.index');
            Route::get('/nominations/{nomination}', [AppNominationController::class, 'show'])->name('nominations.show');
            Route::post('/nominations/{nomination}/accept', [AppNominationController::class, 'accept'])->name('nominations.accept');
            Route::post('/nominations/{nomination}/reject', [AppNominationController::class, 'reject'])->name('nominations.reject');
        });

        Route::middleware('estate.addon:bulk_sms')->group(function () {
            Route::get('/sms-campaigns', [SmsCampaignController::class, 'index'])->name('sms-campaigns.index');
            Route::get('/sms-campaigns/create', [SmsCampaignController::class, 'create'])->name('sms-campaigns.create');
            Route::post('/sms-campaigns', [SmsCampaignController::class, 'store'])->name('sms-campaigns.store');
            Route::get('/sms-campaigns/{sms_campaign}', [SmsCampaignController::class, 'show'])->name('sms-campaigns.show');
        });

        Route::middleware('estate.addon:security_fees')->group(function () {
            Route::get('/security-fees', [SecurityFeeController::class, 'index'])->name('security-fees.index');
            Route::post('/security-fees/plans', [SecurityFeeController::class, 'storePlan'])->name('security-fees.plans.store');
            Route::post('/security-fees/generate', [SecurityFeeController::class, 'generate'])->name('security-fees.generate');
            Route::post('/security-fees/annual-payments', [SecurityFeeController::class, 'recordAnnualPayment'])->name('security-fees.annual-payments.store');
            Route::post('/security-fees/{charge}/payments', [SecurityFeeController::class, 'recordPayment'])->name('security-fees.payments.store');
            Route::get('/security-fees/payments/{payment}/receipt', [SecurityFeeController::class, 'receipt'])->name('security-fees.payments.receipt');
            Route::post('/security-fees/payments/{payment}/approve', [SecurityFeeController::class, 'approvePayment'])->name('security-fees.payments.approve');
            Route::post('/security-fees/payments/{payment}/reject', [SecurityFeeController::class, 'rejectPayment'])->name('security-fees.payments.reject');
        });

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::post('/reports/share', [ReportController::class, 'share'])->name('reports.share');
    });
});

Route::middleware(['auth', 'estate.subscription', 'estate.onboarding'])->prefix('resident')->name('resident.')->group(function () {
    Route::get('/passes', [ResidentVisitorPassController::class, 'index'])->name('passes.index');
    Route::get('/passes/{pass}', [ResidentVisitorPassController::class, 'show'])->name('passes.show');
    Route::post('/passes/{pass}/share-whatsapp', [ResidentVisitorPassController::class, 'shareWhatsApp'])
        ->name('passes.share-whatsapp');

    Route::middleware('estate.addon:elections')->group(function () {
        Route::get('/elections', [ResidentElectionController::class, 'index'])->name('elections.index');
        Route::get('/elections/{election}', [ResidentElectionController::class, 'show'])->name('elections.show');
        Route::post('/elections/{election}/vote', [ResidentElectionController::class, 'vote'])->name('elections.vote');
    });

    Route::middleware('estate.addon:security_fees')->group(function () {
            Route::get('/security-fees', [ResidentSecurityFeeController::class, 'index'])->name('security-fees.index');
            Route::post('/security-fees/{charge}/checkout', [ResidentSecurityFeeController::class, 'checkout'])->name('security-fees.checkout');
            Route::post('/security-fees/{charge}/receipt', [ResidentSecurityFeeController::class, 'uploadReceipt'])->name('security-fees.receipt');
            Route::get('/security-fees/payments/{payment}/receipt', [ResidentSecurityFeeController::class, 'receipt'])->name('security-fees.payments.receipt');
    });
});
