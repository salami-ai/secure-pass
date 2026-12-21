<?php

namespace App\Services;

use App\Mail\ElectionVoteCodeMail;
use App\Models\Election;
use App\Models\ElectionVoter;
use App\Models\ElectionVoterOtp;
use App\Support\AuditLogger;
use App\Support\ElectionBallotKey;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class PublicElectionVoting
{
    public const NOTICE = 'If this address is on the voter list, we emailed a 6-digit code. It expires in 10 minutes.';

    public const WAIT = 'Please wait a few minutes before requesting another code.';

    public const FAILED = 'We could not email a voting code just now. Please try again in a moment.';

    public const INVALID = 'That code is not valid. Request a new one if it has expired.';

    public const ALREADY = 'This email has already voted.';

    public const EXPIRED = 'Your voting session expired. Enter an email to continue.';

    public const TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function __construct(private readonly AuditLogger $audit) {}

    public function requestCode(Election $election, string $email, string $ip): string
    {
        $email = ElectionBallotKey::normalize($email);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'invalid';
        }

        $emailLimit = 'election-vote-send:'.$election->id.':'.ElectionBallotKey::for($election, $email);
        $ipLimit = 'election-vote-send-ip:'.$ip;

        if (RateLimiter::tooManyAttempts($emailLimit, 3) || RateLimiter::tooManyAttempts($ipLimit, 10)) {
            return 'wait';
        }

        RateLimiter::hit($emailLimit, 600);
        RateLimiter::hit($ipLimit, 600);

        $this->audit->record(
            null,
            'election.otp_requested',
            'Someone requested an election voting code',
            $election->estate_id,
            $election,
            [],
            'Election voter',
        );

        $election->loadMissing('estate');

        $voter = ElectionVoter::query()
            ->where('election_id', $election->id)
            ->where('email', $email)
            ->first();

        if (! $voter) {
            return 'sent';
        }

        if ($voter->voted_at !== null) {
            return 'voted';
        }

        $key = ElectionBallotKey::for($election, $email);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        ElectionVoterOtp::query()
            ->where('election_id', $election->id)
            ->where('voter_key', $key)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $otp = ElectionVoterOtp::query()->create([
            'election_id' => $election->id,
            'voter_key' => $key,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'attempts' => 0,
        ]);

        try {
            Mail::to($email)->send(new ElectionVoteCodeMail(
                $code,
                $election->title,
                $election->estate?->name ?? 'your estate',
            ));
        } catch (Throwable $exception) {
            $otp->delete();
            RateLimiter::clear($emailLimit);
            Log::error('Election voting code email failed.', [
                'election_id' => $election->id,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return 'failed';
        }

        return 'sent';
    }

    public function verify(Election $election, string $email, string $code): bool
    {
        $email = ElectionBallotKey::normalize($email);
        $key = ElectionBallotKey::for($election, $email);
        $failLimit = 'election-vote-verify:'.$election->id.':'.$key;

        if (RateLimiter::tooManyAttempts($failLimit, self::MAX_ATTEMPTS)) {
            return false;
        }

        $otp = ElectionVoterOtp::query()
            ->where('election_id', $election->id)
            ->where('voter_key', $key)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= self::MAX_ATTEMPTS) {
            RateLimiter::hit($failLimit, 600);

            return false;
        }

        $otp->increment('attempts');

        if (! Hash::check($code, $otp->code_hash)) {
            RateLimiter::hit($failLimit, 600);

            return false;
        }

        $otp->forceFill(['consumed_at' => now()])->save();
        RateLimiter::clear($failLimit);

        $this->audit->record(
            null,
            'election.otp_verified',
            'A voter verified an election code',
            $election->estate_id,
            $election,
            [],
            'Election voter',
        );

        return true;
    }
}
