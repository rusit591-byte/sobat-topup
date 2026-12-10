@extends('layouts.admin')

@section('title', $transaksi->kode_transaksi)

@section('content')
    <a href="{{ route('admin.transaksi.index') }}" class="text-sm link">&larr; Daftar transaksi</a>

    <div class="mt-2 mb-5 flex flex-wrap items-center gap-3">
        <h1 class="font-mono text-2xl font-extrabold tracking-[-0.02em]">{{ $transaksi->kode_transaksi }}</h1>
        <x-status-badge :status="$transaksi->status_pembayaran" />
        <x-status-badge :status="$transaksi->status_pesanan" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Detail --}}
            <div class="card p-5">
                <h2 class="mb-4 font-semibold">Detail transaksi</h2>
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-gray-500">Pembeli</dt>
                        <dd class="font-medium">
                            {{ $transaksi->nama_pembeli }}
                            @if (! $transaksi->user)
                                <span class="ml-1 rounded-full bg-ink-100 px-2 py-0.5 text-xs font-semibold text-ink-700">tanpa akun</span>
                            @endif
                            <span class="block text-gray-500">{{ $transaksi->email_kontak ?? '-' }}</span>
                            @if ($transaksi->whatsapp_pembeli)
                                <a href="https://wa.me/{{ $transaksi->whatsapp_pembeli }}" target="_blank" rel="noopener" class="link text-sm">WhatsApp +{{ $transaksi->whatsapp_pembeli }}</a>
                            @endif
                        </dd>
                    </div>
                    <div><dt class="text-gray-500">Produk</dt><dd class="font-medium">{{ $transaksi->produk->game->nama_game }} &middot; {{ $transaksi->produk->nama_paket }}</dd></div>
                    <div><dt class="text-gray-500">{{ $transaksi->isVoucher() ? 'Dikirim sebagai' : 'Akun tujuan' }}</dt><dd class="font-mono">{{ $transaksi->tujuan_tampil }}</dd></div>
                    <div><dt class="text-gray-500">Metode bayar</dt><dd>{{ \App\Enums\MetodeBayar::tryFrom($transaksi->metode_bayar)?->label() ?? $transaksi->metode_bayar }}</dd></div>
                    <div><dt class="text-gray-500">Total bayar</dt><dd class="font-semibold"><x-rupiah :value="$transaksi->total_harga" /></dd></div>
                    <div>
                        <dt class="text-gray-500">Modal / margin</dt>
                        <dd>
                            <x-rupiah :value="$transaksi->harga_modal_satuan * $transaksi->jumlah" class="text-gray-500" /> /
                            <x-rupiah :value="($transaksi->harga_satuan - $transaksi->harga_modal_satuan) * $transaksi->jumlah" class="text-green-700" />
                        </dd>
                    </div>
                    <div><dt class="text-gray-500">Ref. pembayaran</dt><dd class="font-mono text-xs">{{ $transaksi->payment_ref ?? '-' }}</dd></div>
                    <div><dt class="text-gray-500">{{ $transaksi->isVoucher() ? 'Kode voucher' : 'Serial number' }}</dt><dd class="font-mono text-xs">{{ $transaksi->serial_number ?? '-' }}</dd></div>
                    <div><dt class="text-gray-500">Dibuat</dt><dd>{{ $transaksi->created_at->format('d M Y H:i:s') }}</dd></div>
                    <div><dt class="text-gray-500">Dibayar</dt><dd>{{ $transaksi->paid_at?->format('d M Y H:i:s') ?? '-' }}</dd></div>
                </dl>
            </div>

            {{-- Riwayat webhook untuk transaksi ini --}}
            <div class="card p-5">
                <h2 class="mb-3 font-semibold">Webhook pembayaran</h2>
                @forelse ($transaksi->webhookLogs as $log)
                    <a href="{{ route('admin.webhook-logs.show', $log) }}" class="flex items-center justify-between gap-3 border-t py-2 text-sm first:border-t-0 hover:bg-gray-50">
                        <span>
                            <span @class([
                                'mr-2 rounded px-1.5 py-0.5 font-mono text-xs',
                                'bg-emerald-100 text-emerald-800' => $log->status_code < 300,
                                'bg-red-100 text-red-800' => $log->status_code >= 300,
                            ])>{{ $log->status_code }}</span>
                            {{ $log->keterangan }}
                        </span>
                        <span class="whitespace-nowrap text-xs text-gray-500">{{ $log->created_at->format('d M H:i:s') }}</span>
                    </a>
                @empty
                    <p class="text-sm text-gray-500">Belum ada webhook yang masuk untuk transaksi ini.</p>
                @endforelse
            </div>

            {{-- Catatan / komplain --}}
            <div class="card p-5">
                <h2 class="mb-3 font-semibold">Catatan</h2>
                <ul class="space-y-3 text-sm">
                    @forelse ($transaksi->catatanTransaksis as $catatan)
                        <li @class([
                            'rounded-md p-3',
                            'bg-sobat-50' => $catatan->user->isAdmin(),
                            'bg-gray-50' => ! $catatan->user->isAdmin(),
                        ])>
                            <p class="text-xs text-gray-500">
                                <span class="font-semibold text-gray-800">{{ $catatan->user->name }}</span>
                                {{ $catatan->user->isAdmin() ? '(admin)' : '(pembeli)' }} &middot; {{ $catatan->created_at->format('d M Y H:i') }}
                            </p>
                            {{-- {{ }} otomatis meng-escape HTML -> aman dari XSS --}}
                            <p class="mt-1 whitespace-pre-line">{{ $catatan->isi_catatan }}</p>
                        </li>
                    @empty
                        <li class="text-gray-500">Belum ada catatan.</li>
                    @endforelse
                </ul>

                <form method="POST" action="{{ route('catatan.store', $transaksi) }}" class="mt-4">
                    @csrf
                    <textarea name="isi_catatan" rows="2" required maxlength="1000" placeholder="Balas pembeli atau tulis catatan internal..."
                              class="field text-sm">{{ old('isi_catatan') }}</textarea>
                    <button type="submit" class="mt-2 btn-ink btn-sm">Kirim catatan</button>
                </form>
            </div>
        </div>

        {{-- Aksi admin --}}
        <div class="space-y-6">
            @if ($transaksi->bisaDiprosesUlang())
                <div class="rounded-lg bg-red-50 p-5 shadow ring-1 ring-red-200">
                    <h2 class="font-semibold text-red-800">Perlu tindakan</h2>
                    <p class="mt-1 text-sm text-red-800">Pembeli sudah membayar, tapi top up gagal dikirim.</p>
                    <form method="POST" action="{{ route('admin.transaksi.proses-ulang', $transaksi) }}" class="mt-3"
                          onsubmit="return confirm('Kirim ulang pesanan ini ke antrean?')">
                        @csrf
                        <button type="submit" class="w-full rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Proses ulang otomatis</button>
                    </form>
                </div>
            @endif

            <div class="card p-5">
                <h2 class="font-semibold">Ubah status manual</h2>
                <p class="mt-1 text-xs text-gray-500">Setiap perubahan tercatat otomatis di bagian Catatan beserta alasannya.</p>

                <form method="POST" action="{{ route('admin.transaksi.update-status', $transaksi) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="status_pembayaran" class="label">Status pembayaran</label>
                        <select id="status_pembayaran" name="status_pembayaran" class="field mt-1.5 text-sm">
                            @foreach ($daftarStatusPembayaran as $s)
                                <option value="{{ $s->value }}" @selected(old('status_pembayaran', $transaksi->status_pembayaran->value) === $s->value)>{{ $s->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="status_pesanan" class="label">Status pesanan</label>
                        <select id="status_pesanan" name="status_pesanan" class="field mt-1.5 text-sm">
                            @foreach ($daftarStatusPesanan as $s)
                                <option value="{{ $s->value }}" @selected(old('status_pesanan', $transaksi->status_pesanan->value) === $s->value)>{{ $s->label() }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">Pilih "Diproses" untuk mengirim ulang ke antrean otomatis.</p>
                        <x-input-error :messages="$errors->get('status_pesanan')" class="mt-1" />
                    </div>

                    <div>
                        <label for="serial_number" class="label">{{ $transaksi->isVoucher() ? 'Kode voucher' : 'Serial number' }} <span class="font-normal text-gray-500">(opsional)</span></label>
                        <input type="text" id="serial_number" name="serial_number" value="{{ old('serial_number') }}" maxlength="100"
                               placeholder="{{ $transaksi->isVoucher() ? 'Isi jika kode voucher dikirim manual' : 'Isi jika top up dikirim manual' }}" class="field mt-1.5 font-mono text-sm">
                    </div>

                    <div>
                        <label for="alasan" class="label">Alasan <span class="text-red-600">*</span></label>
                        <textarea id="alasan" name="alasan" rows="3" required minlength="5" maxlength="500"
                                  placeholder="Mis. pembeli kirim bukti transfer, dikonfirmasi manual"
                                  class="field mt-1.5 text-sm">{{ old('alasan') }}</textarea>
                        <x-input-error :messages="$errors->get('alasan')" class="mt-1" />
                    </div>

                    <button type="submit" class="w-full btn-ink btn-sm">Simpan perubahan status</button>
                </form>
            </div>
        </div>
    </div>
@endsection
