@props(['gelap' => false])
{{-- Logo lengkap: maskot pixel + tulisan "sobat topup" berhuruf pixel. gelap=true untuk latar gelap. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <x-logo-mark class="h-7 w-9 shrink-0 sm:h-[29px] sm:w-[36px]" :kilau="$gelap ? '#FFC83D' : '#1B1736'" :stiker="$gelap" />
    <span @class(['whitespace-nowrap font-pixel text-[21px] leading-none sm:text-[25px]', 'text-white' => $gelap, 'text-ink-900' => ! $gelap])>
        <span class="font-bold">sobat</span> <span class="font-medium">topup</span>
    </span>
    <span class="sr-only">Sobat Top Up</span>
</span>
