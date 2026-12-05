<x-mail::message>
# New estate access request

**{{ $request->estate_name }}** submitted an access request.

- Contact: {{ $request->contact_name }}
- Email: {{ $request->contact_email }}
@if ($request->contact_phone)
- Phone: {{ $request->contact_phone }}
@endif
- Location: {{ $request->city }}, {{ $request->state }}
- Plan: {{ str($request->requested_plan)->headline() }}
@if ($request->approximate_units)
- Units: {{ number_format($request->approximate_units) }}
@endif
- SMS add-on: {{ $request->wants_sms_addon ? 'Requested' : 'Not requested' }}

@if ($request->message)
**Message**

{{ $request->message }}
@endif

<x-mail::button :url="$reviewUrl">
Review request
</x-mail::button>

Secure Pass platform
</x-mail::message>
