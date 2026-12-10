<?php

namespace Database\Factories;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transaksi>
 */
class TransaksiFactory extends Factory
{
    /**
     * Default: transaksi baru dibuat, belum dibayar (pending/pending).
     * Harga di-snapshot dari produk yang dipilih, sama seperti kode order asli nanti.
     */
    public function definition(): array
    {
        return [
            'kode_transaksi' => Transaksi::generateKode(),
            'user_id' => User::factory(),
            'produk_id' => Produk::factory(),
            // Voucher tidak punya akun tujuan (pembeli menerima kode).
            'target_user_id' => fn (array $attrs) => self::voucher($attrs) ? null : (string) fake()->numberBetween(10000000, 999999999),
            'target_server_id' => fn (array $attrs) => self::voucher($attrs) ? null : (string) fake()->numberBetween(1000, 9999),
            'jumlah' => 1,
            'harga_satuan' => fn (array $attrs) => Produk::find($attrs['produk_id'])->harga_jual,
            'harga_modal_satuan' => fn (array $attrs) => Produk::find($attrs['produk_id'])->harga_modal,
            'total_harga' => fn (array $attrs) => $attrs['harga_satuan'] * $attrs['jumlah'],
            'metode_bayar' => fake()->randomElement(['qris', 'bca_va', 'dana', 'gopay']),
            // disebar 30 hari ke belakang supaya grafik dashboard nanti terlihat hidup
            'created_at' => fake()->dateTimeBetween('-30 days', 'now'),
        ];
    }

    /** Dibeli tanpa login: tidak punya user, hanya kontak. */
    public function tamu(): static
    {
        return $this->state(fn (array $attrs) => [
            'user_id' => null,
            'email_pembeli' => fake()->unique()->safeEmail(),
            'whatsapp_pembeli' => fake()->boolean() ? '628'.fake()->numerify('#########') : null,
        ]);
    }

    /** Sudah dibayar, pesanan sedang diproses. */
    public function paid(): static
    {
        return $this->state(fn (array $attrs) => [
            'status_pembayaran' => StatusPembayaran::Paid,
            'status_pesanan' => StatusPesanan::Processing,
            'payment_ref' => 'PAY-'.strtoupper(Str::random(10)),
            'paid_at' => Carbon::parse($attrs['created_at'])->addMinutes(2),
        ]);
    }

    /** Sudah dibayar dan top-up berhasil (ada serial number). */
    public function success(): static
    {
        return $this->paid()->state(fn (array $attrs) => [
            'status_pesanan' => StatusPesanan::Success,
            // closure: dievaluasi setelah produk_id sudah berupa ID (bukan factory)
            'serial_number' => fn (array $attrs) => self::voucher($attrs)
                ? strtoupper(fake()->bothify('????-####-????-####'))
                : 'SN'.fake()->numerify('############'),
        ]);
    }

    /** Tidak dibayar sampai batas waktu. */
    public function expired(): static
    {
        return $this->state(fn (array $attrs) => [
            'status_pembayaran' => StatusPembayaran::Expired,
            'status_pesanan' => StatusPesanan::Failed,
        ]);
    }

    private static function voucher(array $attrs): bool
    {
        return (bool) Produk::find($attrs['produk_id'])?->game?->isVoucher();
    }
}
