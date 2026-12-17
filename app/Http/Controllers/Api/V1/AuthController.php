<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Login aplikasi memakai token Sanctum: setelah masuk, aplikasi menyimpan token
 * dan mengirimnya di header "Authorization: Bearer <token>" pada setiap permintaan.
 * Satu token per perangkat, jadi keluar di HP tidak mengeluarkan perangkat lain.
 */
class AuthController extends Controller
{
    /** POST /api/v1/auth/daftar */
    public function daftar(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'perangkat' => ['nullable', 'string', 'max:100'],
        ]);

        // role tidak bisa dikirim dari luar (bukan $fillable), jadi akun baru selalu pembeli biasa.
        $user = User::create([
            'name' => $data['nama'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        event(new Registered($user));

        return $this->denganToken($user, $data['perangkat'] ?? null, 201);
    }

    /** POST /api/v1/auth/masuk */
    public function masuk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'perangkat' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();

        // Pesan yang sama untuk email tidak terdaftar & password salah: tidak membocorkan email mana yang terdaftar.
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        return $this->denganToken($user, $data['perangkat'] ?? null);
    }

    /** POST /api/v1/auth/keluar: hanya mencabut token perangkat ini. */
    public function keluar(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    /** GET /api/v1/akun */
    public function akun(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    private function denganToken(User $user, ?string $perangkat, int $status = 200): JsonResponse
    {
        $token = $user->createToken($perangkat ?: 'aplikasi')->plainTextToken;

        return response()->json([
            'data' => new UserResource($user),
            'token' => $token,
        ], $status);
    }
}
