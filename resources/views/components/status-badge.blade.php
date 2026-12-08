@props(['status'])

@php
    $warna = match ($status->value) {
        'paid', 'success' => 'bg-green-100 text-green-800',
        'processing' => 'bg-blue-100 text-blue-800',
        'pending' => 'bg-yellow-100 text-yellow-800',
        default => 'bg-red-100 text-red-800', // failed, expired
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-block rounded-full px-2 py-0.5 text-xs font-medium '.$warna]) }}>
    {{ $status->label() }}
</span>
