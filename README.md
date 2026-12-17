<p align="center">
  <img src="public/brand/sobat-mark-512.png" width="96" alt="Maskot Sobat Top Up">
</p>

<h1 align="center">Sobat Top Up</h1>

<p align="center">
  Website top up game dan voucher dengan pembayaran otomatis lewat Midtrans.<br>
  Proyek akhir PKL di PT Metanouva Informatika, dibuat dengan Laravel 12.
</p>

<p align="center">
  <a href="https://sobattopup.alwaysdata.net"><b>Buka website</b></a>
</p>

> **Mode uji coba.** Pembayaran memakai Midtrans **Sandbox** (uang mainan) dan pengiriman
> top up masih **simulasi**: kode SN dan kode voucher dibuat oleh sistem, bukan dari supplier sungguhan.

---

## Fitur

**Untuk pembeli**

- Katalog 15 game dan 6 voucher (Steam Wallet, Roblox, Google Play, dll.), lengkap dengan pencarian dan filter kategori.
- Bagian "Paling sering dibeli" yang dihitung otomatis dari pesanan yang berhasil.
- Beli **tanpa daftar akun**: cukup isi ID game, pilih nominal, pilih pembayaran, dan isi email.
- Pembayaran lewat **QRIS, e-wallet, virtual account, dan gerai retail** (Midtrans Snap).
- Status pesanan diperbarui otomatis setelah pembayaran terverifikasi, dan pesanan yang tidak dibayar sampai batas waktu ditutup otomatis.
- Cek status pesanan kapan saja memakai kode pesanan.
- Kode voucher disamarkan dan baru terbuka setelah pembeli memasukkan email yang cocok.
- Akun opsional: riwayat pesanan, catatan ke admin, login dengan Google.

**Untuk admin**

- Dashboard omzet dan profit (hanya dari pesanan yang berhasil).
- Kelola game, voucher, dan nominal (harga modal dan harga jual, label "Terlaris"/"Hemat").
- Daftar transaksi dengan filter status, game, dan tanggal, serta **ekspor PDF**.
- Ubah status manual (wajib mengisi alasan, tercatat) dan proses ulang pesanan yang gagal.
- Log webhook untuk menelusuri notifikasi pembayaran.

**API dan aplikasi Android**

- REST API berformat JSON di `/api/v1` dengan login token (Laravel Sanctum). Panduan lengkapnya ada di [API.md](API.md).
- Aplikasi Android (Flutter) yang memakai API ini ada di repo [sobat-topup-app](https://github.com/rusit591-byte/sobat-topup-app).
  File APK-nya bisa diunduh dari halaman `/aplikasi` di website.

**Keamanan**

- Harga selalu diambil dari server, bukan dari data yang dikirim browser.
- Notifikasi Midtrans dicek tanda tangannya (`signature_key`, SHA-512) dan diproses sekali saja walau dikirim berulang.
- Pembatasan percobaan (rate limit) untuk pesanan, cek pesanan, dan tebak email voucher.
- Hak akses dengan Policy dan middleware peran (`admin` / `user`).

## Teknologi

| Bagian | Yang dipakai |
| --- | --- |
| Backend | PHP 8.2+, Laravel 12, Sanctum, Socialite, DomPDF |
| Tampilan | Blade, Tailwind CSS 3, Alpine.js, Vite |
| Database | MySQL / MariaDB (tes otomatis memakai SQLite) |
| Pembayaran | Midtrans Snap (Sandbox) |
| Antrean | Laravel Queue (driver `database`) |
| Hosting | alwaysdata (gratis), HTTPS |

Huruf: Plus Jakarta Sans untuk teks dan [Pixelify Sans](resources/fonts/pixelify-sans/OFL.txt) (lisensi OFL) untuk judul dan tombol.

## Struktur database

```mermaid
erDiagram
    users ||--o{ transaksis : "membuat (opsional)"
    users ||--o{ catatan_transaksis : menulis
    games ||--|{ produks : punya
    produks ||--o{ transaksis : dibeli
    transaksis ||--o{ catatan_transaksis : punya
    transaksis ||--o{ webhook_logs : dicatat

    users {
        bigint id PK
        string name
        string email
        string role "admin / user"
        string google_id
    }
    games {
        bigint id PK
        string nama_game
        string slug
        string kategori "mobile / pc / voucher"
        boolean butuh_server
        string gambar
        boolean is_active
    }
    produks {
        bigint id PK
        bigint game_id FK
        string nama_paket
        string kode_sku
        int harga_modal
        int harga_jual
        string label
        boolean is_active
    }
    transaksis {
        bigint id PK
        string kode_transaksi
        bigint user_id FK "kosong untuk tamu"
        bigint produk_id FK
        string email_pembeli
        string target_user_id
        string target_server_id
        int total_harga
        string metode_bayar
        string status_pembayaran "pending / paid / failed / expired"
        string status_pesanan "pending / processing / success / failed"
        string serial_number
        string payment_url
    }
    catatan_transaksis {
        bigint id PK
        bigint transaksi_id FK
        bigint user_id FK
        text isi_catatan
    }
    webhook_logs {
        bigint id PK
        bigint transaksi_id FK
        string source
        string event_id
        json payload_json
        smallint status_code
    }
```

## Alur pembelian

```mermaid
sequenceDiagram
    actor P as Pembeli
    participant W as Sobat Top Up
    participant M as Midtrans
    participant Q as Antrean (ProsesTopUp)

    P->>W: Pilih nominal, isi ID game & email
    W->>W: Simpan pesanan (status pending)
    W->>M: Minta halaman bayar (Snap)
    M-->>P: Halaman pembayaran
    P->>M: Bayar (QRIS / e-wallet / VA)
    M->>W: Notifikasi pembayaran (dicek tanda tangannya)
    W->>W: Status pembayaran: paid
    W->>Q: Jalankan proses top up
    Q->>Q: Kirim item ke akun (simulasi supplier)
    Q-->>P: Email: pesanan berhasil + serial number / kode voucher
```

## Menjalankan di laptop (XAMPP)

Yang dibutuhkan: PHP 8.2+, Composer, Node.js, dan MySQL (dari XAMPP).

```bash
git clone https://github.com/rusit591-byte/sobat-topup.git
cd sobat-topup
composer install
npm install
copy .env.example .env        # di Linux/Mac: cp .env.example .env
php artisan key:generate
```

Buat database kosong `sobat_topup` di phpMyAdmin, sesuaikan bagian `DB_*` di `.env`, lalu:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Buka http://127.0.0.1:8000. Supaya pesanan diproses otomatis, jalankan antrean di jendela cmd lain:

```bash
php artisan queue:work
```

**Akun demo** (hanya dari seeder lokal, tidak ada di server):

| Peran | Email | Password |
| --- | --- | --- |
| Admin | admin@sobattopup.test | password |
| Pembeli | user@sobattopup.test | password |

**Pembayaran Midtrans (opsional).** Isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` dari dashboard
Midtrans Sandbox. Kalau dikosongkan, website tetap jalan dengan alur pembayaran lama (simulasi).

**Email.** Bawaannya `MAIL_MAILER=log`: email tidak dikirim, tetapi ditulis ke `storage/logs/laravel.log`.
Untuk benar-benar mengirim email, isi pengaturan SMTP di bagian `MAIL_*`.

## Pengujian

```bash
php artisan test
```

Ada 196 tes otomatis (Feature dan Unit) untuk pesanan, pembayaran, webhook Midtrans, voucher, hak akses, panel admin, dan API.
Tes memakai SQLite di memori, jadi tidak menyentuh database lokal.

## Deploy

Panduan lengkap memasang website di alwaysdata ada di [DEPLOY.md](DEPLOY.md).
Setelah ada perubahan, cukup `git push` dari laptop lalu jalankan `bash deploy.sh` di server.

## Foto game

Foto game dipasang lewat panel admin (Game > Ubah > Foto game), atau dengan menaruh file di
`public/img/game/` dengan nama sesuai slug game, misalnya `mobile-legends.webp`.

## Struktur folder penting

```
app/
  Enums/            status pembayaran & pesanan, metode bayar, kategori game
  Http/Controllers/ toko, pesanan, pembayaran, admin, webhook (Api/)
  Jobs/ProsesTopUp  proses top up setelah pembayaran berhasil
  Services/         MidtransService, OrderService, PaymentWebhookService, SupplierTopUpService
resources/views/    halaman Blade (catalog, pesanan, riwayat, admin, emails)
tests/Feature/      tes otomatis
deploy.sh           skrip update di server
```

---

Nama dan merek game adalah milik pemiliknya masing-masing. Proyek ini dibuat untuk keperluan belajar.
