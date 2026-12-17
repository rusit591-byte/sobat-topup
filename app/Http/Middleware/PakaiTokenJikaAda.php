<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Untuk API yang boleh dipakai tamu MAUPUN pengguna yang login (mis. membuat pesanan).
 * Kalau aplikasi mengirim token, $request->user() terisi; kalau tidak, tetap jalan sebagai tamu.
 * (Middleware auth:sanctum justru MENOLAK tamu, jadi tidak cocok di sini.)
 */
class PakaiTokenJikaAda
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse('sanctum');

        return $next($request);
    }
}
