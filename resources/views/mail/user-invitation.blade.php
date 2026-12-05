{{-- Estate-aware invitation email --}}
<x-mail::message>
# Hi {{ $userName }},

@if ($estateName)
**{{ $estateName }}** has invited you to join **Secure Pass** — the visitor access system used at your estate gate.
@else
You've been invited to join **Secure Pass** as a platform administrator.
@endif

This invitation was created by an authorized Secure Pass admin for:

- **Account:** {{ $userEmail }}
- **Role:** {{ $roleLabel }}
@if ($estateName)
- **Estate:** {{ $estateName }}@if ($estateCity) ({{ $estateCity }})@endif
@endif

To finish registration, create your own password using the secure link below. Nobody else — including your estate admin — can see or set this password for you.

<x-mail::button :url="$setupUrl" :color="'primary'">
Create your password
</x-mail::button>

**What happens next**
1. Tap the button above (or open the link on your phone).
2. Choose a strong password only you know.
@if ($isEstateAdminInvite)
3. You’ll be signed in and guided through gates, team invites, and billing.
@else
3. Sign in to Secure Pass and start using your {{ strtolower($roleLabel) }} account.
@endif

This link expires in **{{ $expiresLabel }}**. If it expires, use Forgot password on the login page or ask your admin to resend the invitation.

**Your security**
- Secure Pass will never ask for your password by email.
- If you did not expect this invitation, ignore this message — no account access is possible until a password is created.
@if ($estateContactEmail)
- Questions? Reply to this email or contact {{ $estateContactEmail }}.
@endif

Thanks,<br>
@if ($estateName)
{{ $estateName }} · Powered by Secure Pass
@else
The Secure Pass team
@endif
</x-mail::message>
