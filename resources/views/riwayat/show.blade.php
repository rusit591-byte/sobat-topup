@extends('layouts.public')

@section('title', 'Transaksi '.$transaksi->kode_transaksi)

@section('content')

    <a href="{{ route('riwayat.index') }}" class="text-sm text-ink-500 hover:text-ink-900">Riwayat pesanan</a>

    <div class="mt-2 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start">
        <div class="min-w-0 space-y-6">
            {{-- Pemilik akun yang login boleh langsung melihat kode voucher --}}
            @include('pesanan.partials.status', ['kodeTerbuka' => true])

            {{-- Catatan / komplain ke admin --}}
            <section class="card p-5 sm:p-6" aria-labelledby="judul-catatan">
                <h2 id="judul-catatan" class="text-lg font-extrabold tracking-[-0.02em]">Catatan</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @forelse ($transaksi->catatanTransaksis as $catatan)
                        <li @class([
                            'rounded-xl p-3.5',
                            'bg-sobat-50 ring-1 ring-inset ring-sobat-200' => $catatan->user->isAdmin(),
                            'bg-ink-50' => ! $catatan->user->isAdmin(),
                        ])>
                            <p class="flex flex-wrap gap-x-2 text-xs text-ink-500">
                                <span class="font-bold text-ink-800">{{ $catatan->user->isAdmin() ? 'Admin Sobat Top Up' : $catatan->user->name }}</span>
                                <span>{{ $catatan->created_at->format('d M Y, H:i') }}</span>
                            </p>
                            <p class="mt-1 whitespace-pre-line">{{ $catatan->isi_catatan }}</p>
                        </li>
                    @empty
                        <li class="text-ink-500">Belum ada catatan. Ada kendala dengan pesanan ini? Tulis di bawah.</li>
                    @endforelse
                </ul>

                <form method="POST" action="{{ route('catatan.store', $transaksi) }}" class="mt-4">
                    @csrf
                    <label for="isi_catatan" class="sr-only">Catatan</label>
                    <textarea id="isi_catatan" name="isi_catatan" rows="3" required minlength="3" maxlength="1000"
                              placeholder="Mis. diamond belum masuk ke akun saya" class="field">{{ old('isi_catatan') }}</textarea>
                    <x-input-error :messages="$errors->get('isi_catatan')" class="mt-1.5" />
                    <button type="submit" class="btn-ink btn-sm mt-3">Kirim catatan</button>
                </form>
            </section>
        </div>

        @include('pesanan.partials.rincian')
    </div>
@endsection
