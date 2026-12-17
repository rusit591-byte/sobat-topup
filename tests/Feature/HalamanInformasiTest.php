<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HalamanInformasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_bantuan_menjawab_pertanyaan_umum(): void
    {
        config(['services.midtrans.expiry_menit' => 45]);

        $this->get(route('bantuan'))
            ->assertOk()
            ->assertSee('Bagaimana cara top up?')
            ->assertSee('45 menit sejak pesanan dibuat')
            ->assertSee('BCA, BRI, BNI, dan Mandiri');
    }

    public function test_kontak_cs_whatsapp_hanya_tampil_kalau_diatur(): void
    {
        config(['services.cs.whatsapp' => null]);
        $this->get(route('bantuan'))->assertDontSee('wa.me', false)->assertSee('Buka riwayat');

        config(['services.cs.whatsapp' => '6281234567890']);
        $this->get(route('bantuan'))->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_syarat_dan_privasi_bisa_dibuka_dari_footer(): void
    {
        $this->get('/')
            ->assertSee(route('bantuan'), false)
            ->assertSee(route('syarat'), false)
            ->assertSee(route('privasi'), false);

        $this->get(route('syarat'))->assertOk()->assertSee('Syarat &amp; Ketentuan', false)->assertSee('Data pesanan');
        $this->get(route('privasi'))->assertOk()->assertSee('Kebijakan Privasi')->assertSee('Data yang kami simpan');
    }

    public function test_halaman_aplikasi_berisi_tautan_unduh_dan_cara_memasang(): void
    {
        config([
            'services.aplikasi_android.url' => 'https://contoh.test/unduh/sobat-topup.apk',
            'services.aplikasi_android.versi' => '1.2.3',
        ]);

        $this->get(route('aplikasi'))
            ->assertOk()
            ->assertSee('href="https://contoh.test/unduh/sobat-topup.apk"', false)
            ->assertSee('Versi 1.2.3')
            ->assertSee('Langkah memasang')
            ->assertSee(asset('img/aplikasi/qr.svg'), false);

        // Bisa ditemukan dari beranda (di bawah kolom cari), header, dan footer
        $this->get('/')
            ->assertSee('Unduh aplikasi Android')
            ->assertSee('href="'.route('aplikasi').'"', false);
        $this->get(route('bantuan'))->assertSee('>Aplikasi</a>', false);
    }

    public function test_keterangan_mode_uji_coba_hanya_saat_dinyalakan(): void
    {
        config(['app.mode_uji_coba' => true]);
        $this->get(route('syarat'))->assertSee('mode uji coba');

        config(['app.mode_uji_coba' => false]);
        $this->get(route('syarat'))->assertDontSee('mode uji coba');
    }
}
