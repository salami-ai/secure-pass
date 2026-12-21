<x-mail::message>
# Your voting code

Use this code to vote in **{{ $electionTitle }}** at **{{ $estateName }}**.

# {{ $code }}

The code expires in 10 minutes and can be used once. If you did not ask for it, you can ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
