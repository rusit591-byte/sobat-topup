@props(['gelap' => false])
{{-- Logo lengkap: maskot + tulisan "sobat topup". gelap=true untuk latar gelap. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <x-logo-mark class="h-8 w-8 shrink-0 sm:h-9 sm:w-9" :kilau="$gelap ? '#FFC83D' : '#1B1736'" :stiker="$gelap" />
    <span @class(['whitespace-nowrap text-xl leading-none sm:text-[1.375rem] tracking-[-0.03em]', 'text-white' => $gelap, 'text-ink-900' => ! $gelap])>
        <span class="font-extrabold">sobat</span> <span class="font-medium">topup</span>
    </span>
    <span class="sr-only">Sobat Top Up</span>
</span>
