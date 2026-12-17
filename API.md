# API Sobat Top Up (v1)

Pintu data untuk aplikasi mobile. Semua alamat diawali:

```
https://sobattopup.alwaysdata.net/api/v1
```

Di laptop (`php artisan serve`): `http://127.0.0.1:8000/api/v1`. Dari emulator Android, laptop dipanggil lewat
`http://10.0.2.2:8000/api/v1`; dari HP sungguhan, pakai alamat IP laptop di Wi-Fi yang sama.

## Aturan umum

- Kirim header `Accept: application/json` di **setiap** permintaan.
- Isi permintaan (body) dikirim sebagai JSON: `Content-Type: application/json`.
- Endpoint akun memakai token: `Authorization: Bearer <token>`. Token didapat dari `auth/daftar` atau `auth/masuk`
  dan disimpan aplikasi (misalnya di secure storage).
- Waktu memakai format ISO 8601 zona WIB, contoh `2026-12-17T10:40:46+07:00`. Harga berupa angka rupiah tanpa titik.
- Setiap error berisi `message` yang sudah berbahasa Indonesia, jadi aplikasi bisa langsung menampilkannya.

| Kode | Arti | Contoh isi |
| --- | --- | --- |
| 200 / 201 | Berhasil / berhasil dibuat | |
| 401 | Belum masuk atau token tidak berlaku | `{"message": "Silakan masuk terlebih dahulu."}` |
| 403 | Bukan pesanan milikmu | `{"message": "Kamu tidak punya akses ke data ini."}` |
| 404 | Tidak ditemukan | `{"message": "Kode pesanan tidak ditemukan."}` |
| 409 | Pesanan sudah tidak menunggu pembayaran | `{"message": "Pesanan ini sudah tidak menunggu pembayaran."}` |
| 422 | Isian salah; detail per kolom ada di `errors` | lihat contoh di bawah |
| 429 | Terlalu banyak percobaan | `{"message": "Terlalu banyak percobaan. Tunggu sebentar, lalu coba lagi."}` |

Contoh 422:

```json
{
  "message": "ID akun wajib diisi. (dan 2 kesalahan lainnya)",
  "errors": {
    "target_user_id": ["ID akun wajib diisi."],
    "email_pembeli": ["Email wajib diisi supaya kode pesanan bisa kami kirim."],
    "target_server_id": ["Zone ID wajib diisi untuk game ini."]
  }
}
```

## Daftar endpoint

| Metode | Alamat | Login | Batas per menit | Kegunaan |
| --- | --- | --- | --- | --- |
| GET | `/games` | tidak | 60 | Daftar game & voucher yang dijual |
| GET | `/games/{slug}` | tidak | 60 | Detail game, nominal, aturan isian |
| GET | `/metode-bayar` | tidak | 60 | Daftar cara bayar |
| POST | `/pesanan` | opsional | 10 | Buat pesanan + link pembayaran |
| GET | `/pesanan/{kode}` | opsional | 60 | Cek status pesanan |
| POST | `/pesanan/{kode}/bayar` | tidak | 10 | Minta ulang link pembayaran |
| POST | `/pesanan/{kode}/buka-kode` | tidak | 5 | Buka kode voucher dengan email pembeli |
| POST | `/auth/daftar` | tidak | 5 | Buat akun, dapat token |
| POST | `/auth/masuk` | tidak | 5 | Masuk, dapat token |
| POST | `/auth/keluar` | ya | 60 | Cabut token perangkat ini |
| GET | `/akun` | ya | 60 | Data akun |
| GET | `/riwayat` | ya | 60 | Pesanan milik akun (10 per halaman) |
| GET | `/riwayat/{kode}` | ya | 60 | Detail pesanan milik akun |

"Opsional" artinya boleh tanpa token (tamu). Kalau token dikirim, pesanan tercatat di akun itu.

## Katalog

### `GET /games`

```json
{
  "data": [
    {
      "slug": "mobile-legends",
      "nama": "Mobile Legends",
      "publisher": "Moonton",
      "kategori": { "kode": "mobile", "label": "Game HP" },
      "is_voucher": false,
      "gambar_url": "https://sobattopup.alwaysdata.net/storage/games/mobile-legends.webp",
      "harga_mulai": 1500
    }
  ],
  "populer": ["mobile-legends", "free-fire", "genshin-impact"]
}
```

`kategori.kode`: `mobile`, `pc`, atau `voucher`. `populer` berisi slug game yang paling sering dibeli
(kosong kalau datanya belum cukup). `gambar_url` bisa `null` kalau foto belum dipasang.

### `GET /games/{slug}`

```json
{
  "data": {
    "slug": "mobile-legends",
    "nama": "Mobile Legends",
    "judul_beli": "Top up Mobile Legends",
    "isian": {
      "butuh_id_akun": true,
      "label_akun": "User ID",
      "butuh_server": true,
      "label_server": "Zone ID",
      "pilihan_server": [],
      "petunjuk_id": "Buka profil di game. User ID dan Zone ID ada di bawah nama."
    },
    "cara_pakai": null,
    "produk": [
      { "id": 1, "nama": "5 Diamonds", "label": null, "harga": 1500 },
      { "id": 2, "nama": "86 Diamonds", "label": "Terlaris", "harga": 21000 }
    ]
  }
}
```

Cara memakai `isian` di formulir aplikasi:
- `butuh_id_akun` `false` (voucher): jangan tampilkan kolom ID.
- `butuh_server` `true`: tampilkan kolom server berlabel `label_server`.
  Kalau `pilihan_server` berisi daftar, tampilkan sebagai pilihan (dropdown); kalau kosong, kolom isian biasa.
- `produk` sudah urut dari yang termurah. `cara_pakai` berisi petunjuk menukar voucher.

### `GET /metode-bayar`

```json
{
  "data": [
    { "kode": "qris", "nama": "QRIS", "nama_lengkap": "QRIS", "grup": "QRIS",
      "keterangan": "Scan dari aplikasi bank atau e-wallet apa pun" },
    { "kode": "dana", "nama": "DANA", "nama_lengkap": "DANA", "grup": "E-wallet",
      "keterangan": "Bayar langsung dari aplikasinya" }
  ]
}
```

Kelompokkan tombol menurut `grup`. Nilai `kode` dikirim sebagai `metode_bayar` saat membuat pesanan.

## Pesanan

### `POST /pesanan`

```json
{
  "produk_id": 2,
  "target_user_id": "12345678",
  "target_server_id": "1234",
  "metode_bayar": "qris",
  "email_pembeli": "budi@gmail.com",
  "whatsapp_pembeli": "081234567890"
}
```

- `target_user_id` dan `target_server_id` tidak dikirim untuk voucher.
- `email_pembeli` wajib untuk tamu. Pengguna yang login memakai email akunnya.
- `whatsapp_pembeli` opsional.
- Harga **tidak** dikirim: server selalu menghitungnya sendiri dari `produk_id`.

Jawaban `201`:

```json
{
  "data": {
    "kode": "TRX-261217-MFMMLH",
    "game": { "slug": "mobile-legends", "nama": "Mobile Legends", "gambar_url": null, "is_voucher": false },
    "produk": "86 Diamonds",
    "jumlah": 1,
    "tujuan": "12345678 (1234)",
    "total_harga": 21000,
    "metode_bayar": { "kode": "qris", "nama": "QRIS" },
    "status_pembayaran": { "kode": "pending", "label": "Menunggu Pembayaran" },
    "status_pesanan": { "kode": "pending", "label": "Menunggu" },
    "serial_number": null,
    "kode_voucher": null,
    "kode_voucher_samaran": null,
    "email": "bu***@gmail.com",
    "bisa_dibayar": true,
    "batas_bayar": "2026-12-17T11:40:46+07:00",
    "dibuat_pada": "2026-12-17T10:40:46+07:00",
    "dibayar_pada": null
  },
  "pembayaran": {
    "url": "https://app.sandbox.midtrans.com/snap/v4/redirection/7c1e0d2a",
    "pesan": null
  }
}
```

Kalau `pembayaran.url` bernilai `null`, tampilkan `pembayaran.pesan`. Pesanannya tetap tersimpan, dan link bisa
diminta lagi lewat `POST /pesanan/{kode}/bayar`.

### `GET /pesanan/{kode}`

Isinya sama dengan `data` di atas. Kode tidak peka huruf besar/kecil. Untuk orang selain pemilik, email dan kode
voucher disamarkan (`kode_voucher` `null`, `kode_voucher_samaran` misalnya `ABCD-****-****-NPQR`).

Nilai status:

| `status_pembayaran.kode` | `status_pesanan.kode` | Artinya |
| --- | --- | --- |
| `pending` | `pending` | Menunggu pembayaran (sampai `batas_bayar`) |
| `paid` | `processing` | Sudah dibayar, sedang dikirim |
| `paid` | `success` | Berhasil; `serial_number` atau kode voucher terisi |
| `paid` | `failed` | Dibayar tapi gagal dikirim; admin akan menindaklanjuti |
| `expired` / `failed` | `failed` | Tidak dibayar sampai batas waktu, atau dibatalkan |

### `POST /pesanan/{kode}/bayar`

Jawaban `200`: `{"data": {"url": "https://app.sandbox.midtrans.com/...", "pesan": null}}`.
`409` kalau pesanan sudah tidak menunggu pembayaran, `503` kalau pembayaran online sedang tidak bisa dibuka.

### `POST /pesanan/{kode}/buka-kode`

Body: `{"email": "budi@gmail.com"}`. Jawaban `200`: `{"data": {"kode_voucher": "ABCD-EFGH-JKLM-NPQR"}}`.
`422` kalau email tidak cocok. Dibatasi 5 kali per menit, dihitung bersama dengan percobaan di website.

## Alur pembayaran di aplikasi

1. `POST /pesanan`, lalu buka `pembayaran.url` di WebView (atau browser).
2. Setelah pembeli selesai, Midtrans mengarahkan ke `https://sobattopup.alwaysdata.net/pembayaran/kembali?...`.
   Saat WebView akan membuka alamat yang diawali `/pembayaran/kembali`, tutup WebView dan kembali ke layar status.
3. Di layar status, panggil `GET /pesanan/{kode}` tiap 5 detik sampai `status_pesanan.kode` menjadi
   `success` atau `failed`.

## Akun

### `POST /auth/daftar`

```json
{ "nama": "Sari", "email": "sari@gmail.com", "password": "rahasia123",
  "password_confirmation": "rahasia123", "perangkat": "HP Sari" }
```

### `POST /auth/masuk`

```json
{ "email": "sari@gmail.com", "password": "rahasia123", "perangkat": "HP Sari" }
```

Keduanya menjawab:

```json
{
  "data": { "nama": "Sari", "email": "sari@gmail.com", "bergabung_pada": "2026-12-17T10:40:46+07:00" },
  "token": "1|Eqydp6gHcu1TwOzfAekK9zGsrYvIdZIDglw98JH4e7081257"
}
```

`perangkat` hanya nama token (opsional). Email atau password salah dijawab `422` dengan pesan
`"Email atau password salah."`, tanpa memberi tahu mana yang salah.

### `POST /auth/keluar`

Mencabut token yang sedang dipakai. Perangkat lain tetap masuk.

### `GET /akun`

`{"data": {"nama": "Sari", "email": "sari@gmail.com", "bergabung_pada": "..."}}`

### `GET /riwayat`

Parameter opsional: `cari` (kode pesanan atau ID akun), `status` (`pending`, `paid`, `failed`, `expired`), `page`.
Isinya daftar pesanan (format sama dengan pesanan di atas, email dan kode voucher lengkap), plus `meta`
(`current_page`, `last_page`, `total`) dan `links` (`next` bernilai `null` di halaman terakhir).

### `GET /riwayat/{kode}`

Detail satu pesanan milik akun, termasuk `kode_voucher` lengkap. Pesanan orang lain dijawab `403`.

## Mencoba API tanpa aplikasi

Dari cmd laptop (contoh ke server):

```
curl -H "Accept: application/json" https://sobattopup.alwaysdata.net/api/v1/games
```

Atau pakai Postman: buat request `GET`, isi alamatnya, dan tambahkan header `Accept: application/json`.
