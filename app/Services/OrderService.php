<?php

namespace App\Services;

use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class OrderService
{
    private const MAKS_PERCOBAAN_KODE = 3;

    /**
     * Membuat transaksi baru (pembayaran pending, pesanan pending).
     *
     * Harga SELALU dibaca dari database, tidak pernah dari input pengguna.
     *
     * @param  array{target_user_id: string, target_server_id?: string|null, metode_bayar: string}  $data
     */
    public function create(User $user, int $produkId, array $data): Transaksi
    {
        for ($percobaan = 1; $percobaan <= self::MAKS_PERCOBAAN_KODE; $percobaan++) {
            try {
                return DB::transaction(fn () => $this->simpan($user, $produkId, $data));
            } catch (UniqueConstraintViolationException $e) {
                // kode_transaksi bentrok (sangat jarang terjadi) -> ulangi dengan kode baru
                if ($percobaan === self::MAKS_PERCOBAAN_KODE) {
                    throw $e;
                }
            }
        }

        throw new RuntimeException('Gagal membuat kode transaksi unik.');
    }

    private function simpan(User $user, int $produkId, array $data): Transaksi
    {
        // Baca ulang produk di dalam transaksi supaya harga yang dipakai = harga terbaru.
        $produk = Produk::with('game')->lockForUpdate()->findOrFail($produkId);

        if (! $produk->is_active || ! $produk->game->is_active) {
            throw ValidationException::withMessages([
                'produk_id' => 'Produk ini sedang tidak tersedia.',
            ]);
        }

        $jumlah = 1;

        return Transaksi::create([
            'kode_transaksi' => Transaksi::generateKode(),
            'user_id' => $user->id,
            'produk_id' => $produk->id,
            'target_user_id' => $data['target_user_id'],
            // Game tanpa server: abaikan server ID kalau tetap dikirim.
            'target_server_id' => $produk->game->butuh_server ? ($data['target_server_id'] ?? null) : null,
            'jumlah' => $jumlah,
            // SNAPSHOT harga saat order dibuat
            'harga_satuan' => $produk->harga_jual,
            'harga_modal_satuan' => $produk->harga_modal,
            'total_harga' => $produk->harga_jual * $jumlah,
            'metode_bayar' => $data['metode_bayar'],
        ]);
    }
}
