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
git branch -M main
git push -u origin main
```

Saat pertama kali `push`, Windows membuka jendela login GitHub. Masuk saja.
Kalau muncul `remote origin already exists`, abaikan: alamat GitHub sudah tersambung.
Setelah push, pastikan di GitHub **tidak ada file `.env`** (yang boleh hanya `.env.example` dan `env.produksi.example`).

---

## 2. Di panel alwaysdata: siapkan server

Buka admin.alwaysdata.com, lalu:

| Menu | Yang dilakukan |
| --- | --- |
| **Environment > PHP** | Pilih versi **8.3**: paling dekat dengan PHP 8.2 di laptop, dan masih mendapat pembaruan keamanan. |
| **Remote access > SSH/SFTP** | Edit user `NAMAAKUN`: isi **password SSH baru** (klik SHOW untuk mengecek), centang **Enable password login**, Submit. |
| **Databases > MySQL > USERS** | Edit user `NAMAAKUN`: isi **password database baru** (klik SHOW), Submit. |
| **Databases > MySQL > DATABASES** | **Add a database** bernama `NAMAAKUN_sobat`, beri user `NAMAAKUN` **full access**. |

> **Tiga password berbeda.** Login panel alwaysdata, password SSH, dan password database
> adalah tiga hal terpisah. Atur ulang password SSH dan database seperti di atas supaya pasti
> tahu isinya. Hati-hati: Chrome suka mengisi kotak password otomatis. Hapus dulu isinya
> sebelum mengetik.

---

## 3. Lewat SSH: pasang aplikasi

Buka **Command Prompt** di laptop (folder mana saja):

```
ssh -o ServerAliveInterval=30 NAMAAKUN@ssh-NAMAAKUN.alwaysdata.net
```

- Pertama kali ditanya `continue connecting (yes/no)?`, ketik `yes`.
- Masukkan **password SSH**. Saat diketik **tidak terlihat sama sekali**: itu normal.
- `ServerAliveInterval=30` mencegah sambungan putus kalau cmd didiamkan.
- Berhasil masuk jika tulisan di depan kursor menjadi `NAMAAKUN@ssh...:~$`.
  Semua perintah di bawah dijalankan **di sini**, bukan di `C:\...>` (laptop).

### 3a. Ambil kode & pasang library

```bash
cd ~
git clone https://github.com/USERNAME/sobat-topup.git
cd sobat-topup
php -v                     # harus PHP 8.3.x
composer install --no-dev --optimize-autoloader
```

### 3b. Buat `.env` server (tanpa nano)

```bash
cp env.produksi.example .env
sed -i 's/NAMAAKUN/namaakunmu/g' .env
sed -i 's/^CS_WHATSAPP=$/CS_WHATSAPP=628xxxxxxxxxx/' .env
```

Isi **password database** (diketik tidak terlihat, aman untuk simbol apa pun):

```bash
read -rsp "Ketik password database lalu Enter: " P; echo; P="$P" php -r '$v=getenv("P"); $s=file_get_contents(".env"); $s=preg_replace_callback("/^DB_PASSWORD=.*$/m", fn() => "DB_PASSWORD=".json_encode($v, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE), $s); file_put_contents(".env",$s); echo "tersimpan\n";'; unset P
```

Isi **Server Key Midtrans** (tempel dengan klik kanan, tidak terlihat):

```bash
read -rsp "Tempel Server Key lalu Enter: " K; echo; sed -i "s|^MIDTRANS_SERVER_KEY=.*|MIDTRANS_SERVER_KEY=$K|" .env; unset K
```

Cek tanpa menampilkan rahasianya:

```bash
for k in DB_PASSWORD MIDTRANS_SERVER_KEY; do grep -q "^$k=." .env && echo "$k terisi" || echo "$k KOSONG"; done
```

> `PAYMENT_WEBHOOK_SECRET` **sengaja dikosongkan** di server. Jalur `webhook:simulasi`
> lalu menolak semua permintaan, jadi tidak ada yang bisa memalsukan pembayaran lewat situ.
> Pembayaran di server memakai Midtrans.

### 3c. Siapkan aplikasi

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=GameSeeder --force
php artisan admin:buat
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Catatan:
- `migrate` sekaligus mengetes database. `Access denied for user` = `DB_PASSWORD` salah:
  atur ulang di **Databases > MySQL > USERS**, isi ulang dengan perintah 3b, lalu ulangi `migrate`.
- `GameSeeder` hanya mengisi katalog game & voucher. Akun dan transaksi demo **tidak** dibuat di server.
- Kalau sambungan SSH putus di tengah `admin:buat`, masuk lagi dan jalankan ulang. Jika akunnya
  ternyata sudah ada, jawab `yes` untuk menjadikannya admin.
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

Simpan, **tunggu sekitar 1 menit**, lalu buka **https://NAMAAKUN.alwaysdata.net** (tekan Ctrl+Shift+R).
Beranda dengan pita kuning "Mode uji coba" harus muncul. Kalau masih halaman bawaan alwaysdata,
perubahannya belum aktif: tunggu sebentar lagi.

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
- **Frequency**: pilih **Every** `1` **minutes**

Artinya: tiap menit worker menyala, memproses semua pesanan yang menunggu, lalu berhenti.
Pesanan paling lama menunggu sekitar 1 menit setelah dibayar.

Tambah **satu tugas lagi** untuk menutup pesanan yang tidak dibayar sampai batas waktu
(kalau pembeli tidak memilih cara bayar, Midtrans tidak pernah mengirim kabar "kedaluwarsa"):

- **Type**: Command
- **Command**:
  ```
  php /home/NAMAAKUN/sobat-topup/artisan pesanan:tutup-kedaluwarsa
  ```
- **Frequency**: **Every** `5` **minutes**

Pesanan ditutup sekitar 70 menit setelah dibuat (batas bayar 60 menit + jeda 10 menit).
Sebelum menutup, sistem bertanya dulu ke Midtrans, jadi pesanan yang ternyata sudah dibayar tetap diproses.

---

## 6. Sambungkan Midtrans Sandbox

1. Masuk ke dashboard.midtrans.com, pastikan mode **Sandbox** (bukan Production).
2. Buat Server Key: **Settings > Access Keys > General Credentials > Generate server key**,
   dengan izin **Snap Checkout = Write**, **Core API = Read**, sisanya None. Salin kuncinya
   saat itu juga. Client Key tidak diperlukan.
3. Tempel kunci ke `.env` server dengan perintah di langkah 3b. Kalau `config:cache` sudah
   pernah dijalankan, jalankan lagi `php artisan config:cache` setelah mengubah `.env`.
4. Di dashboard Midtrans, **Settings > Payment**, isi **Payment notification URL**:
   ```
   https://NAMAAKUN.alwaysdata.net/api/webhook/midtrans
   ```
5. Di halaman yang sama, isi **Finish Redirect URL** (dan Unfinish / Error jika ada):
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
| Pesanan tidak dibayar tetap "Menunggu pembayaran" | Cek tugas `pesanan:tutup-kedaluwarsa` di langkah 5, atau jalankan perintah itu sekali lewat SSH. |
| Email tidak sampai | Cek folder Spam. Pastikan `MAIL_MAILER=smtp` dan `MAIL_HOST=smtp-NAMAAKUN.alwaysdata.net`, lalu `php artisan config:cache`. |
| Tombol "Bayar sekarang" error | Cek `MIDTRANS_SERVER_KEY` (kunci **Sandbox**), lalu `php artisan config:cache`. |
| Status tetap "Menunggu pembayaran" padahal sudah bayar | Cek **View notification history** di dashboard Midtrans dan log server. `Cek status Midtrans gagal ... 403` = izin kunci kurang (Core API harus Read). |
| SSH: `Connection closed` setelah mengetik password | Password SSH salah. Atur ulang di **Remote access > SSH/SFTP**. |
| Gambar sampul tidak muncul | `php artisan storage:link`. Gambar dari laptop tidak ikut Git: unggah ulang lewat panel admin. |

---

## 10. Email dan WhatsApp CS

**Email** dikirim lewat server email alwaysdata, tanpa password. Di `.env` server:
```
MAIL_MAILER=smtp
MAIL_HOST=smtp-NAMAAKUN.alwaysdata.net
MAIL_PORT=587
MAIL_FROM_ADDRESS="noreply@NAMAAKUN.alwaysdata.net"
```
Lalu `php artisan config:cache`. Untuk mengetes (ganti alamat tujuannya):
```
php artisan tinker --execute="Mail::raw('Tes email', fn (\$m) => \$m->to('emailmu@gmail.com')->subject('Tes'));"
```

**WhatsApp CS**: isi `CS_WHATSAPP=6281234567890` (62 tanpa 0 di depan), lalu `php artisan config:cache`.
Tombol "Chat CS di WhatsApp" muncul di halaman Bantuan dan footer.

---

## Sebelum menerima uang asli

Paket Free alwaysdata hanya untuk pemakaian pribadi/non-komersial, dan Midtrans masih Sandbox.
Untuk jualan sungguhan: pindah ke hosting berbayar, verifikasi akun Midtrans lalu pakai kunci
**Production** (`MIDTRANS_IS_PRODUCTION=true`), sambungkan supplier asli, lalu matikan
`MODE_UJI_COBA`. Langkah deploy di atas tetap sama.
