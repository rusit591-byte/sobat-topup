@extends('layouts.public')

@section('title', $game->judul_beli)

@section('hero')
    <section class="border-b border-ink-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 pb-5 pt-4 sm:px-6 sm:pb-6 sm:pt-5">
            <nav aria-label="Lokasi halaman" class="text-[13px] text-ink-600">
                <a href="{{ route('home') }}" class="hover:text-ink-900">Beranda</a>
                <span aria-hidden="true">/</span>
                @if ($game->isVoucher())
                    <a href="{{ route('home', ['kategori' => 'voucher']) }}#game" class="hover:text-ink-900">Voucher</a>
                    <span aria-hidden="true">/</span>
                @endif
                <span aria-current="page">{{ $game->nama_game }}</span>
            </nav>
            <div class="mt-3 flex items-center gap-3.5 sm:mt-3.5 sm:gap-[18px]">
                <x-game-cover :game="$game" kecil class="slot h-14 w-14 shrink-0 sm:h-[76px] sm:w-[76px]" style="--takik: 6px" />
                <div class="min-w-0">
                    <h1 class="font-pixel text-[27px] font-bold leading-[1.1] sm:text-4xl">{{ $game->judul_beli }}</h1>
                    <p class="mt-1 text-[13px] text-ink-600 sm:text-sm">
                        @if ($game->isVoucher())
                            Kode voucher dikirim ke email setelah pembayaran terverifikasi.
                        @else
                            {{ $game->publisher ? $game->publisher.'. ' : '' }}Item masuk otomatis ke akunmu setelah pembayaran terverifikasi.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('content')
    @php
        $dataProduk = $produks->map(fn ($p) => ['id' => $p->id, 'nama' => $p->nama_paket, 'harga' => $p->harga_jual])->values();
        $labelMetode = collect(\App\Enums\MetodeBayar::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()]);
        $daftarServer = $game->daftarServer();
        $voucher = $game->isVoucher();
        $nomor = 0; // nomor langkah: voucher tidak punya langkah "data akun"
    @endphp

    <form method="POST" action="{{ route('order.store') }}"
          class="grid gap-5 pb-28 sm:gap-6 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start lg:pb-0"
          x-data="{
              produks: @js($dataProduk),
              labelMetode: @js($labelMetode),
              produkId: @js(old('produk_id') ? (int) old('produk_id') : null),
              metode: @js(old('metode_bayar')),
              akun: @js(old('target_user_id', '')),
              server: @js(old('target_server_id', '')),
              email: @js(old('email_pembeli', '')),
              get produk() { return this.produks.find((p) => p.id === this.produkId) ?? null },
              rupiah(angka) { return 'Rp ' + Number(angka || 0).toLocaleString('id-ID') },
          }">
        @csrf

        <div class="min-w-0 space-y-4 sm:space-y-5">
            @if ($errors->any())
                <div class="rounded-[10px] border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
                    <p class="font-bold">Pesanan belum bisa dibuat.</p>
                    <p>Periksa bagian yang ditandai merah di bawah.</p>
                </div>
            @endif

            @if ($voucher)
                {{-- Voucher: tidak ada ID akun, tampilkan cara pakai di awal supaya pembeli yakin sebelum bayar --}}
                @if ($game->cara_pakai)
                    <section class="card px-4 py-[18px] sm:p-6" aria-labelledby="cara-pakai">
                        <h2 id="cara-pakai" class="judul-pixel text-xl sm:text-[22px]">Cara pakai voucher</h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ $game->cara_pakai }}</p>
                    </section>
                @endif
            @else
                {{-- Langkah: akun --}}
                <section class="card px-4 py-[18px] sm:p-6" aria-labelledby="langkah-akun">
                    @php($nomor++)
                    <x-judul-langkah id="langkah-akun" :nomor="$nomor">Masukkan data akun</x-judul-langkah>

                    <div @class(['mt-4 grid gap-3 sm:mt-5 sm:gap-4', 'grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] sm:grid-cols-2' => $game->butuh_server])>
                        <div>
                            <label for="target_user_id" class="label">{{ $game->label_akun_tampil }}</label>
                            <input id="target_user_id" name="target_user_id" type="text" required maxlength="50" autocomplete="off"
                                   x-model="akun" value="{{ old('target_user_id') }}"
                                   placeholder="Masukkan {{ $game->label_akun_tampil }}" class="field mt-1.5">
                            @error('target_user_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($game->butuh_server)
                            <div>
                                <label for="target_server_id" class="label">{{ $game->label_server_tampil }}</label>
                                @if ($daftarServer)
                                    <select id="target_server_id" name="target_server_id" required x-model="server" class="field mt-1.5">
                                        <option value="">Pilih {{ mb_strtolower($game->label_server_tampil) }}</option>
                                        @foreach ($daftarServer as $server)
                                            <option value="{{ $server }}" @selected(old('target_server_id') === $server)>{{ $server }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input id="target_server_id" name="target_server_id" type="text" required maxlength="50" autocomplete="off"
                                           x-model="server" value="{{ old('target_server_id') }}"
                                           placeholder="{{ $game->label_server_tampil }}" class="field mt-1.5">
                                @endif
                                @error('target_server_id')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        @endif
                    </div>

                    @if ($game->petunjuk_id)
                        <details class="mt-4 rounded-lg bg-ink-50 px-3.5 py-3 text-sm sm:px-4">
                            <summary class="cursor-pointer font-semibold">Cara menemukan {{ $game->label_akun_tampil }}</summary>
                            <p class="mt-2 leading-relaxed text-ink-700">{{ $game->petunjuk_id }}</p>
                        </details>
                    @endif
                </section>
            @endif

            {{-- Langkah: nominal --}}
            <section class="card px-4 py-[18px] sm:p-6" aria-labelledby="langkah-nominal">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    @php($nomor++)
                    <x-judul-langkah id="langkah-nominal" :nomor="$nomor">Pilih nominal</x-judul-langkah>
                    <p class="text-[13px] text-ink-600">{{ $produks->count() }} pilihan</p>
                </div>

                @if ($produks->isEmpty())
                    <p class="mt-5 rounded-lg bg-ink-50 p-4 text-sm text-ink-600">Nominal untuk {{ $voucher ? 'voucher' : 'game' }} ini sedang disiapkan. Cek lagi nanti, ya.</p>
                @else
                    <div class="mt-[18px] grid grid-cols-2 gap-x-2.5 gap-y-3.5 sm:mt-5 sm:grid-cols-3 sm:gap-x-3 xl:grid-cols-4" role="radiogroup" aria-labelledby="langkah-nominal">
                        @foreach ($produks as $produk)
                            <label class="relative block">
                                <input type="radio" name="produk_id" value="{{ $produk->id }}" x-model.number="produkId"
                                       class="peer sr-only" @checked((int) old('produk_id') === $produk->id)>
                                <span class="pick flex min-h-[4.75rem] flex-col justify-between gap-1.5 sm:min-h-[5.125rem] sm:gap-2">
                                    @if ($produk->label)
                                        <span class="lencana absolute -top-2.5 right-2">{{ $produk->label }}</span>
                                    @endif
                                    <span class="pr-5 text-sm font-bold leading-snug">{{ $produk->nama_paket }}</span>
                                    <span class="text-sm text-ink-700">Rp {{ number_format($produk->harga_jual, 0, ',', '.') }}</span>
                                </span>
                                <x-centang-pixel class="pointer-events-none absolute bottom-3 right-2.5 hidden h-3.5 w-4 peer-checked:block" />
                            </label>
                        @endforeach
                    </div>
                @endif

                @error('produk_id')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </section>

            {{-- Langkah: pembayaran --}}
            <section class="card px-4 py-[18px] sm:p-6" aria-labelledby="langkah-bayar">
                @php($nomor++)
                <x-judul-langkah id="langkah-bayar" :nomor="$nomor">Pilih pembayaran</x-judul-langkah>

                <div class="mt-4 space-y-[18px] sm:mt-5 sm:space-y-5">
                    @foreach ($metodePerGrup as $grup => $daftarMetode)
                        <fieldset>
                            <legend class="text-sm font-bold">{{ $grup }}</legend>
                            <p class="text-[13px] text-ink-600">{{ $daftarMetode[0]->keterangan() }}</p>
                            <div class="mt-2.5 grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
                                @foreach ($daftarMetode as $metode)
                                    <label class="relative block">
                                        <input type="radio" name="metode_bayar" value="{{ $metode->value }}" x-model="metode"
                                               class="peer sr-only" @checked(old('metode_bayar') === $metode->value)>
                                        <span class="pick flex min-h-[3.25rem] items-center justify-center py-3 text-center text-sm font-bold">
                                            {{ $metode->labelPendek() }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>

                @error('metode_bayar')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </section>

            {{-- Langkah terakhir (khusus tamu): kontak untuk bukti & kode pesanan --}}
            @guest
                <section class="card px-4 py-[18px] sm:p-6" aria-labelledby="langkah-kontak">
                    @php($nomor++)
                    <x-judul-langkah id="langkah-kontak" :nomor="$nomor">{{ $voucher ? 'Kirim kode voucher ke' : 'Kirim bukti pesanan ke' }}</x-judul-langkah>
                    <p class="mt-2 text-[13px] leading-relaxed text-ink-600 sm:text-sm">
                        {{ $voucher ? 'Kode voucher, kode pesanan, dan status pembelian dikirim ke sini.' : 'Kode pesanan dan status pembelian dikirim ke sini.' }}
                        Tidak perlu daftar akun.
                    </p>

                    <div class="mt-4 grid gap-3 sm:mt-5 sm:grid-cols-2 sm:gap-4">
                        <div>
                            <label for="email_pembeli" class="label">Email</label>
                            <input id="email_pembeli" name="email_pembeli" type="email" required maxlength="255" autocomplete="email"
                                   x-model="email" value="{{ old('email_pembeli') }}" placeholder="nama@email.com" class="field mt-1.5">
                            @error('email_pembeli')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="whatsapp_pembeli" class="label">WhatsApp <span class="font-normal text-ink-600">(opsional)</span></label>
                            <input id="whatsapp_pembeli" name="whatsapp_pembeli" type="tel" inputmode="tel" maxlength="20" autocomplete="tel"
                                   value="{{ old('whatsapp_pembeli') }}" placeholder="081234567890" class="field mt-1.5">
                            @error('whatsapp_pembeli')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>
            @endguest
        </div>

        {{-- Ringkasan --}}
        <aside class="lg:sticky lg:top-24" aria-labelledby="ringkasan">
            <div class="rounded-[10px] border-2 border-ink-900 bg-white px-4 py-[18px] sm:p-6">
                <h2 id="ringkasan" class="judul-pixel text-xl sm:text-[22px]">Ringkasan pesanan</h2>

                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-600">{{ $voucher ? 'Voucher' : 'Game' }}</dt>
                        <dd class="text-right font-semibold">{{ $game->nama_game }}</dd>
                    </div>
                    @unless ($voucher)
                        <div class="flex justify-between gap-4">
                            <dt class="text-ink-600">Akun</dt>
                            <dd class="min-w-0 break-all text-right font-semibold"
                                x-text="akun ? (akun + (server ? ' (' + server + ')' : '')) : 'Belum diisi'">Belum diisi</dd>
                        </div>
                    @endunless
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-600">Item</dt>
                        <dd class="text-right font-semibold" x-text="produk ? produk.nama : 'Belum dipilih'">Belum dipilih</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-600">Pembayaran</dt>
                        <dd class="text-right font-semibold" x-text="metode ? labelMetode[metode] : 'Belum dipilih'">Belum dipilih</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-ink-600">{{ $voucher ? 'Kode dikirim ke' : 'Bukti ke' }}</dt>
                        @auth
                            <dd class="min-w-0 break-all text-right font-semibold">{{ auth()->user()->email }}</dd>
                        @else
                            <dd class="min-w-0 break-all text-right font-semibold" x-text="email || 'Belum diisi'">Belum diisi</dd>
                        @endauth
                    </div>
                </dl>

                <div class="mt-[18px] flex items-baseline justify-between gap-4 border-t-2 border-dashed border-ink-300 pt-4">
                    <span class="text-sm font-semibold">Total bayar</span>
                    <span class="text-[28px] font-extrabold leading-none" x-text="rupiah(produk?.harga)">Rp 0</span>
                </div>

                <div class="mt-[22px] hidden lg:block">
                    <button type="submit" class="btn-sobat btn-sobat-penuh text-[22px]">Beli sekarang</button>
                </div>
                @guest
                    <p class="mt-4 text-center text-sm text-ink-700">Punya akun? <a href="{{ route('login') }}" class="link">Masuk</a> supaya pesanan tersimpan di Riwayat.</p>
                @endguest

                <p class="mt-3.5 text-xs leading-relaxed text-ink-600">
                    @if ($voucher)
                        Pastikan voucher ini cocok untuk akunmu sebelum membayar. Kode yang sudah terkirim tidak bisa ditukar atau dikembalikan.
                    @else
                        Cek lagi ID akunmu sebelum membayar. Item yang sudah terkirim ke ID yang salah tidak bisa ditarik kembali.
                    @endif
                </p>
            </div>
        </aside>

        {{-- Bilah beli di HP --}}
        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-ink-200 bg-white/95 px-4 py-3 backdrop-blur lg:hidden">
            <div class="mx-auto flex max-w-6xl items-center gap-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs text-ink-600" x-text="produk ? produk.nama : 'Belum pilih nominal'">Belum pilih nominal</p>
                    <p class="text-xl font-extrabold leading-tight" x-text="rupiah(produk?.harga)">Rp 0</p>
                </div>
                <button type="submit" class="btn-sobat px-[18px] text-[19px]">Beli sekarang</button>
            </div>
        </div>
    </form>
@endsection
