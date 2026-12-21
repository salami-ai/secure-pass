<x-mail::message>
# Vote recorded

Your ballot in **{{ $electionTitle }}** was recorded at **{{ $recordedAt }}** (Africa/Lagos).

Receipt code: **{{ $receiptCode }}**

Your vote is final and cannot be changed.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
