{{-- Pita mode uji coba: tampil selama MODE_UJI_COBA=true (Midtrans masih Sandbox). --}}
@if (config('app.mode_uji_coba'))
    <div class="bg-sobat-500 px-4 py-2 text-center text-xs font-semibold text-ink-900 sm:text-sm" role="note">
        Mode uji coba: pembayaran memakai uang mainan (Midtrans Sandbox), tidak ada uang asli yang ditarik.
    </div>
@endif
