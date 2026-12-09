@props(['status'])

@php
    $warna = match ($status->value) {
        'paid', 'success' => 'bg-emerald-100 text-emerald-800',
        'processing' => 'bg-sky-100 text-sky-800',
        'pending' => 'bg-sobat-100 text-sobat-800',
        default => 'bg-rose-100 text-rose-800', // failed, expired
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold '.$warna]) }}>
    {{ $status->label() }}
</span>
