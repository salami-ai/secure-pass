<?php

namespace App\Jobs;

use App\Mail\EstateAccessRequestAdminMail;
use App\Mail\EstateAccessRequestReceivedMail;
use App\Models\EstateAccessRequest;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class NotifyEstateAccessRequestSubmitted implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public EstateAccessRequest $accessRequest)
    {
        $this->onQueue('mail');
    }

    public function handle(): void
    {
        $request = $this->accessRequest->fresh();

        if (! $request) {
            return;
        }

        Mail::to($request->contact_email)->send(new EstateAccessRequestReceivedMail($request));

        $admins = User::query()
            ->where('role', 'platform_admin')
            ->pluck('email')
            ->filter()
            ->all();

        if ($admins === []) {
            return;
        }

        $reviewUrl = url('/app/platform/access-requests/'.$request->getKey());

        Mail::to($admins)->send(new EstateAccessRequestAdminMail($request, $reviewUrl));
    }
}
