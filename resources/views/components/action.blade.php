@props([
    'type' => 'view',
    'href' => null,
    'label' => null,
    'showLabel' => null,
    'as' => null,
])

@php
    $type = in_array($type, ['view', 'edit', 'share'], true) ? $type : 'view';

    $defaults = [
        'view' => 'View',
        'edit' => 'Edit',
        'share' => 'Share',
    ];

    $title = $label ?: $defaults[$type];
    $tag = $as ?: ($href ? 'a' : 'button');
    $hasButtonClass = str_contains((string) $attributes->get('class'), 'btn-');
    $showLabel = $showLabel ?? $hasButtonClass;
@endphp

<{{ $tag }}
    {{ $attributes->class([
        'action-icon',
        'action-icon--'.$type,
        'action-icon--labeled' => $showLabel,
    ])->merge(array_filter([
        'href' => $tag === 'a' ? $href : null,
        'type' => $tag === 'button' ? ($attributes->get('type') ?: 'submit') : null,
        'title' => $title,
        'aria-label' => $title,
    ])) }}
>
    <svg class="action-icon__svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @if ($type === 'view')
            <path d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
            <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        @elseif ($type === 'edit')
            <path d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
            <path d="M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
        @else
            <path d="M7.217 10.907a2.25 2.25 0 100 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186l9.566-5.314m-9.566 7.5l9.566 5.314m0 0a2.25 2.25 0 103.935 2.186 2.25 2.25 0 00-3.935-2.186zm0-12.814a2.25 2.25 0 103.933-2.185 2.25 2.25 0 00-3.933 2.185z" />
        @endif
    </svg>
    @if ($showLabel)
        <span class="action-icon__label">{{ $title }}</span>
    @endif
    {{ $slot }}
</{{ $tag }}>
