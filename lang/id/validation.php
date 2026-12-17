<?php

/*
 * Pesan validasi bahasa Indonesia (dipakai website dan API).
 * Pesan khusus per formulir tetap ditulis di Form Request masing-masing;
 * aturan yang tidak ada di sini memakai pesan bahasa Inggris (fallback).
 */
return [
    'accepted' => ':Attribute harus disetujui.',
    'after_or_equal' => ':Attribute harus tanggal yang sama atau setelah :date.',
    'alpha_dash' => ':Attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
    'array' => ':Attribute harus berupa daftar.',
    'before_or_equal' => ':Attribute harus tanggal yang sama atau sebelum :date.',
    'boolean' => ':Attribute harus bernilai ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi salah.',
    'date' => ':Attribute bukan tanggal yang benar.',
    'email' => 'Format :attribute belum benar.',
    'enum' => ':Attribute yang dipilih tidak tersedia.',
    'exists' => ':Attribute yang dipilih tidak tersedia.',
    'file' => ':Attribute harus berupa file.',
    'gte' => [
        'numeric' => ':Attribute minimal sama dengan :value.',
    ],
    'image' => ':Attribute harus berupa gambar.',
    'in' => ':Attribute yang dipilih tidak tersedia.',
    'integer' => ':Attribute harus berupa angka bulat.',
    'lowercase' => ':Attribute harus memakai huruf kecil.',
    'max' => [
        'array' => ':Attribute maksimal berisi :max item.',
        'file' => ':Attribute maksimal :max kilobyte.',
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'mimes' => ':Attribute harus berupa file: :values.',
    'min' => [
        'array' => ':Attribute minimal berisi :min item.',
        'file' => ':Attribute minimal :min kilobyte.',
        'numeric' => ':Attribute minimal :min.',
        'string' => ':Attribute minimal :min karakter.',
    ],
    'numeric' => ':Attribute harus berupa angka.',
    'password' => [
        'letters' => ':Attribute harus berisi minimal satu huruf.',
        'mixed' => ':Attribute harus berisi huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus berisi minimal satu angka.',
        'symbols' => ':Attribute harus berisi minimal satu simbol.',
        'uncompromised' => ':Attribute ini pernah bocor di internet. Pakai kata sandi lain.',
    ],
    'regex' => 'Format :attribute belum benar.',
    'required' => ':Attribute wajib diisi.',
    'required_if' => ':Attribute wajib diisi.',
    'same' => ':Attribute dan :other harus sama.',
    'string' => ':Attribute harus berupa teks.',
    'unique' => ':Attribute ini sudah dipakai.',
    'url' => 'Format :attribute belum benar.',

    'custom' => [],

    'attributes' => [
        'name' => 'nama',
        'nama' => 'nama',
        'email' => 'email',
        'password' => 'kata sandi',
        'password_confirmation' => 'konfirmasi kata sandi',
        'current_password' => 'kata sandi saat ini',
        'perangkat' => 'nama perangkat',
        'produk_id' => 'nominal',
        'target_user_id' => 'ID akun',
        'target_server_id' => 'server',
        'metode_bayar' => 'metode pembayaran',
        'isi_catatan' => 'catatan',
        'harga_modal' => 'harga modal',
        'harga_jual' => 'harga jual',
        'kode_sku' => 'kode SKU',
        'nama_paket' => 'nama paket',
    ],
];
