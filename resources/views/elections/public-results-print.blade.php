<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $election->title }} — Results sheet</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            color: #111;
            background: #f4f4f5;
        }
        .sheet {
            max-width: 210mm;
            margin: 0 auto;
            background: #fff;
            padding: 16mm 14mm;
        }
        h1 { font-size: 1.45rem; margin: 0 0 0.25rem; }
        h2 { font-size: 1.05rem; margin: 1rem 0 0.25rem; }
        p { margin: 0.25rem 0; }
        .result-candidate {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin: 0.35rem 0;
            padding: 0.25rem 0;
            break-inside: avoid;
        }
        .result-candidate__meta { min-width: 0; flex: 1; }
        .result-candidate__meta p { margin: 0; }
        .result-winner { border-left: 3px solid #111; padding-left: 0.5rem; }
        .result-note { font-weight: 700; margin-left: 0.35rem; }
        .result-tie { font-weight: 700; }
        .signature { margin-top: 1.75rem; break-inside: avoid; }
        .signature__line {
            width: 70mm;
            border-bottom: 1px solid #111;
            height: 1.6rem;
            margin-bottom: 0.35rem;
        }
        .sheet-actions { margin: 1rem auto; max-width: 210mm; padding: 0 1rem; display: flex; gap: 1rem; flex-wrap: wrap; }
        a { color: #0f3d32; }
        @media (max-width: 640px) {
            .sheet { padding: 1.25rem 1rem; }
            .result-candidate { align-items: flex-start; }
        }
        @media print {
            @page { size: A4 portrait; margin: 12mm; }
            body { background: #fff; }
            .sheet { max-width: none; margin: 0; padding: 0; }
            .no-print { display: none !important; }
            a { color: #111; text-decoration: none; }
        }
    </style>
</head>
<body>
    <div class="sheet-actions no-print">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ route('elections.public.results', ['token' => $election->public_vote_token]) }}">Back to results</a>
        <a href="{{ route('elections.public.receipts', ['token' => $election->public_vote_token]) }}">View receipt list</a>
    </div>
    <article class="sheet">
        @include('elections.partials.published-results')
        @if ($summary['closed'] ?? false)
            <div class="signature">
                <div class="signature__line"></div>
                <p>Pastor Akeem Salami</p>
                <p>Electoral Umpire</p>
            </div>
        @endif
    </article>
</body>
</html>
