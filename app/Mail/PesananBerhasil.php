<?php

namespace App\Mail;

use App\Models\Transaksi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Dikirim setelah pesanan sukses.
 * Untuk voucher, email inilah "barang"-nya: berisi kode voucher + cara pakai.
 */
class PesananBerhasil extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Transaksi $transaksi) {}

    public function envelope(): Envelope
    {
        $this->transaksi->loadMissing('produk.game');

        return new Envelope(
            subject: $this->transaksi->isVoucher()
                ? "Kode voucher {$this->transaksi->produk->nama_paket} untuk pesanan {$this->transaksi->kode_transaksi}"
                : "Top up {$this->transaksi->kode_transaksi} berhasil",
        );
    }

    public function content(): Content
    {
        $this->transaksi->loadMissing('produk.game');

        return new Content(
            markdown: 'emails.pesanan-berhasil',
            with: [
                'tautan' => route('pesanan.show', $this->transaksi),
            ],
        );
    }
}
