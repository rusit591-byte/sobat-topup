<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Membuat akun admin di server.
 * Di server tidak ada akun demo (admin@sobattopup.test hanya untuk laptop),
 * jadi admin pertama dibuat lewat perintah ini:
 *
 *   php artisan admin:buat
 */
class BuatAdmin extends Command
{
    protected $signature = 'admin:buat {--nama= : Nama admin} {--email= : Email untuk login}';

    protected $description = 'Membuat akun admin baru (atau menjadikan akun yang sudah ada sebagai admin)';

    public function handle(): int
    {
        $nama = $this->option('nama') ?: $this->ask('Nama admin');
        $email = mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Email untuk login'))));

        $akunLama = User::where('email', $email)->first();

        if ($akunLama) {
            if (! $this->confirm("Akun {$email} sudah ada. Jadikan admin?", true)) {
                return self::FAILURE;
            }

            $akunLama->forceFill(['role' => UserRole::Admin])->save();
            $this->info("{$email} sekarang admin.");

            return self::SUCCESS;
        }

        $password = (string) $this->secret('Password (minimal 8 karakter, tidak tampil saat diketik)');
        $ulang = (string) $this->secret('Ulangi password');

        $validator = Validator::make(
            ['name' => $nama, 'email' => $email, 'password' => $password, 'password_confirmation' => $ulang],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email:rfc', 'max:255'],
                'password' => ['required', 'confirmed', Password::min(8)],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $admin = new User(['name' => $nama, 'email' => $email, 'password' => Hash::make($password)]);
        // role & email_verified_at sengaja tidak ada di $fillable -> diisi langsung.
        $admin->forceFill(['role' => UserRole::Admin, 'email_verified_at' => now()])->save();

        $this->info("Admin {$email} berhasil dibuat. Masuk lewat /login.");

        return self::SUCCESS;
    }
}
