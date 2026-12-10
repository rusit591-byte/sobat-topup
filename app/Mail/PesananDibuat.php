<?php

namespace App\Mail;

use App\Enums\MetodeBayar;
use App\Models\Transaksi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email konfirmasi berisi kode pesanan & tautan cek status.
 * Penting untuk pembeli tamu: tanpa email ini mereka bisa kehilangan kode pesanannya.
 * ShouldQueue -> dikirim di background, checkout tidak jadi lambat.
 */
class PesananDibuat extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Transaksi $transaksi) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Pesanan {$this->transaksi->kode_transaksi} menunggu pembayaran",
        );
    }

    public function content(): Content
    {
        $this->transaksi->loadMissing('produk.game');

        return new Content(
            markdown: 'emails.pesanan-dibuat',
            with: [
                'metode' => MetodeBayar::tryFrom($this->transaksi->metode_bayar)?->label() ?? $this->transaksi->metode_bayar,
                'tautan' => route('pesanan.show', $this->transaksi),
            ],
        );
    }
}
