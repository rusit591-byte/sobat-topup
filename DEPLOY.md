# Panduan deploy Sobat Top Up ke alwaysdata (gratis)

Hasil akhir: website online di **https://NAMAAKUN.alwaysdata.net** dengan pembayaran
Midtrans **Sandbox** (uang mainan) dan auto-ACC berjalan sendiri.

> Di seluruh panduan ini, ganti `NAMAAKUN` dengan nama akun alwaysdata-mu
> dan `USERNAME` dengan username GitHub-mu.

Gambaran alurnya:

```
Laptop  --git push-->  GitHub  --git pull-->  Server alwaysdata  <--notifikasi--  Midtrans
```

---

## 1. Di laptop: kirim kode ke GitHub

### 1a. Bangun tampilan (CSS/JS)

Server gratis tidak menjalankan `npm`, jadi hasil build ikut dikirim lewat Git
(folder `public/build` sudah tidak di-ignore).

```
cd C:\xampp\htdocs\sobat-topup
npm run build
php artisan test
```

### 1b. Buat repository di GitHub

1. Buka github.com, klik **New repository**.
2. Nama: `sobat-topup`. Pilih **Public** (paling mudah; file `.env` berisi rahasia tidak pernah ikut terkirim).
3. **Jangan** centang "Add a README". Klik **Create repository**.

> Mau **Private**? Bisa, tapi saat `git clone` di server kamu harus memasukkan
> *Personal Access Token* GitHub sebagai password (GitHub > Settings > Developer settings).

### 1c. Kirim kode

```
git add -A
git commit -m "siap deploy"
git remote add origin https://github.com/USERNAME/sobat-topup.git
git push -u origin master
```

Saat pertama kali `push`, Windows membuka jendela login GitHub. Masuk saja.

---

## 2. Di panel alwaysdata: siapkan server

Buka admin.alwaysdata.com, lalu:

| Menu | Yang dilakukan |
| --- | --- |
| **Environment > PHP** | Pilih versi **8.3** (dipakai saat menjalankan `php` lewat SSH). |
| **Remote access > SSH** | Ubah user SSH, nyalakan **login dengan password**. |
| **Databases > MySQL** | Tambah database bernama `sobat` (nama lengkapnya jadi `NAMAAKUN_sobat`). Beri hak akses ke user `NAMAAKUN` dan **catat password user MySQL**-nya. |

---

## 3. Lewat SSH: pasang aplikasi

Buka **Command Prompt** di laptop:

```
ssh NAMAAKUN@ssh-NAMAAKUN.alwaysdata.net
```

Masukkan password akun alwaysdata. Lalu jalankan satu per satu:

```bash
cd ~
git clone https://github.com/USERNAME/sobat-topup.git
cd sobat-topup

composer install --no-dev --optimize-autoloader

cp env.produksi.example .env
nano .env
```

Di `nano`, ganti semua `NAMAAKUN`, isi `DB_PASSWORD`, dan isi `PAYMENT_WEBHOOK_SECRET`
(buat dengan `php -r "echo bin2hex(random_bytes(32));"`). Kunci Midtrans diisi di langkah 6.
Simpan dengan **Ctrl+O, Enter**, keluar dengan **Ctrl+X**.

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=GameSeeder --force
php artisan admin:buat
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Catatan:
- `GameSeeder` hanya mengisi katalog game & voucher. Akun dan transaksi demo **tidak** dibuat di server.
- `admin:buat` menanyakan nama, email, dan password admin. Password tidak tampil saat diketik, itu normal.
- Kalau muncul `composer: command not found`, pasang dulu:
  `php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" && php composer-setup.php && rm composer-setup.php`,
  lalu pakai `php composer.phar install --no-dev --optimize-autoloader`.

---

## 4. Arahkan website ke folder `public`

Panel alwaysdata > **Web > Sites** > ubah situs `NAMAAKUN.alwaysdata.net`:

- **Type**: PHP
- **PHP version**: 8.3
- **Root directory**: `/sobat-topup/public`

Simpan, lalu buka **https://NAMAAKUN.alwaysdata.net**. Beranda dengan pita kuning "Mode uji coba" harus muncul.

> Root directory **harus** ke folder `public`. Kalau diarahkan ke folder proyek,
> file rahasia seperti `.env` bisa ikut terbuka ke internet.

---

## 5. Jalankan antrean (auto-ACC)

Pesanan yang sudah dibayar diproses oleh *queue*. Paket gratis tidak punya proses yang
menyala terus, jadi antrean dijalankan tiap menit lewat tugas terjadwal.

Panel > **Advanced > Scheduled tasks** > tambah tugas:

- **Type**: Command
- **Command**:
  ```
  php /home/NAMAAKUN/sobat-topup/artisan queue:work --stop-when-empty --max-time=50
  ```
- **Frequency**: setiap menit (crontab `* * * * *`)

Artinya: tiap menit worker menyala, memproses semua pesanan yang menunggu, lalu berhenti.
Pesanan paling lama menunggu sekitar 1 menit setelah dibayar.

---

## 6. Sambungkan Midtrans Sandbox

1. Masuk ke dashboard.midtrans.com, pastikan mode **Sandbox** (bukan Production).
2. **Settings > Access Keys**: salin **Server Key** dan **Client Key**.
3. Di SSH:
   ```bash
   cd ~/sobat-topup
   nano .env          # isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY
   php artisan config:cache
   ```
4. Di dashboard Midtrans, isi **Payment Notification URL** (menu Settings > Payment / Configuration):
   ```
   https://NAMAAKUN.alwaysdata.net/api/webhook/midtrans
   ```
5. Di tempat yang sama (atau Settings > Snap Checkout), isi **Finish**, **Unfinish**, dan **Error Redirect URL**
   dengan alamat yang sama:
   ```
   https://NAMAAKUN.alwaysdata.net/pembayaran/kembali
   ```
   Tanpa ini, pembeli yang menutup / gagal di halaman Midtrans dilempar ke `example.com`.
   (Saat mencoba di laptop, isi sementara dengan `http://127.0.0.1:8000/pembayaran/kembali`.)

> **Server Key itu rahasia.** Hanya taruh di `.env`. Jangan kirim lewat chat, jangan di-commit.

---

## 7. Coba beli

1. Buka website, beli apa saja (misalnya Steam Wallet) tanpa login.
2. Kamu dibawa ke halaman pembayaran Midtrans. Catat nomor VA atau salin kode QR-nya.
3. Buka **simulator.sandbox.midtrans.com**, pilih metode yang sama, masukkan nomor VA / kode QR, lalu bayar.
4. Kembali ke halaman pesanan. Status berubah jadi **Pembayaran diterima**, lalu **Berhasil**
   dalam sekitar 1 menit (setelah antrean berjalan).
5. Cek panel admin > **Log Webhook**: notifikasi dari Midtrans tercatat dengan sumber `midtrans`.

Kalau notifikasi Midtrans belum sampai, halaman pesanan tetap menanyakan status sendiri ke
Midtrans setiap kali dibuka (maksimal sekali per 10 detik). Jadi status tetap ikut berubah.

---

## 8. Memperbarui website

Setiap ada perubahan:

**Di laptop**
```
npm run build
php artisan test
git add -A
git commit -m "pesan perubahan"
git push
```

**Di server (SSH)**
```bash
cd ~/sobat-topup
bash deploy.sh
```

`deploy.sh` mengambil kode terbaru, memasang library, menjalankan migrasi, membangun ulang
cache, dan me-restart worker. Selama proses, pengunjung melihat halaman "sedang diperbarui".

---

## 9. Kalau ada masalah

| Gejala | Coba |
| --- | --- |
| Halaman "500 Server Error" | `tail -n 40 ~/sobat-topup/storage/logs/laravel-*.log` |
| Sudah ubah `.env` tapi tidak berpengaruh | `php artisan config:cache` |
| Tampilan berantakan (tanpa CSS) | Pastikan sudah `npm run build` di laptop dan folder `public/build` ikut ter-push. |
| Status macet di "Sedang dikirim" | Cek tugas terjadwal di langkah 5. Log-nya ada di panel (ikon log di samping tugas). |
| Tombol "Bayar sekarang" error | Cek `MIDTRANS_SERVER_KEY` (harus kunci **Sandbox**, diawali `SB-Mid-server-`), lalu `php artisan config:cache`. |
| Gambar sampul tidak muncul | `php artisan storage:link`. Gambar dari laptop tidak ikut Git: unggah ulang lewat panel admin. |

---

## 10. Opsional: kirim email sungguhan lewat Gmail

Secara bawaan email hanya ditulis ke log (`MAIL_MAILER=log`). Kode voucher tetap bisa
dibuka pembeli di halaman pesanan. Untuk mengirim email sungguhan:

1. Akun Google > Keamanan: nyalakan **Verifikasi 2 Langkah**, lalu buat **Sandi Aplikasi**.
2. Di `.env` server:
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=emailmu@gmail.com
   MAIL_PASSWORD=sandi-aplikasi-16-huruf
   MAIL_FROM_ADDRESS=emailmu@gmail.com
   ```
3. `php artisan config:cache`

---

## Sebelum menerima uang asli

Paket Free alwaysdata hanya untuk pemakaian pribadi/non-komersial, dan Midtrans masih Sandbox.
Untuk jualan sungguhan: pindah ke hosting berbayar, verifikasi akun Midtrans lalu pakai kunci
**Production** (`MIDTRANS_IS_PRODUCTION=true`), sambungkan supplier asli, lalu matikan
`MODE_UJI_COBA`. Langkah deploy di atas tetap sama.
