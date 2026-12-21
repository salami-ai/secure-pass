@props(['candidate', 'size' => 64])

@php($edge = max(40, (int) $size))

<span {{ $attributes->merge(['style' => "display:inline-flex;width:{$edge}px;height:{$edge}px;min-width:{$edge}px;border-radius:0.5rem;overflow:hidden;background:#e2e8f0;align-items:center;justify-content:center;font-weight:700;color:#334155;line-height:1;"]) }}>
    @if ($candidate->photoUrl())
        <img
            src="{{ $candidate->photoUrl() }}"
            alt="{{ $candidate->name }}"
            loading="lazy"
            width="{{ $edge }}"
            height="{{ $edge }}"
            style="width:100%;height:100%;object-fit:cover;display:block;"
        >
    @else
        <span aria-hidden="true" style="font-size:0.95rem;letter-spacing:0.02em;">{{ $candidate->initials() }}</span>
    @endif
</span>
