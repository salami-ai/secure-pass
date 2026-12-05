<x-mail::message>
@if ($decision === 'approved')
# Your Secure Pass estate access was approved

Hi {{ $request->contact_name }},

**{{ $request->estate_name }}** is ready on Secure Pass with a **{{ $trialDays }}-day trial**.

We sent a separate invitation email so you can create your estate admin password. Use that link — you cannot log in until a password is set.

After you create your password, Secure Pass walks you through:
1. Confirming estate details
2. Naming your gates
3. Inviting a guard and resident
4. Reviewing billing before the trial ends

<x-mail::button :url="$loginUrl">
Already set a password? Log in
</x-mail::button>
@else
# Update on your Secure Pass access request

Hi {{ $request->contact_name }},

We reviewed the request for **{{ $request->estate_name }}** and are unable to approve it at this time.

@if ($request->admin_notes)
**Note from our team**

{{ $request->admin_notes }}
@endif

If you still need help, reply to this email or submit a new request with updated estate details.
@endif

Thanks,<br>
The Secure Pass team
</x-mail::message>
