<x-mail::message>
# We received your request for **{{ $request->estate_name }}**

Hi {{ $request->contact_name }},

Thanks for requesting Secure Pass access. Our team will review your estate details and follow up shortly.

**Summary**
- Estate: {{ $request->estate_name }}
- Location: {{ $request->city }}, {{ $request->state }}
- Plan interest: {{ str($request->requested_plan)->headline() }}
@if ($request->approximate_units)
- Approx. units: {{ number_format($request->approximate_units) }}
@endif

**What happens next**
1. We review your gate setup and estate size
2. We create your estate workspace on approval
3. You receive an invite to set your estate admin password

Thanks,<br>
The Secure Pass team
</x-mail::message>
