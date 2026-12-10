<?php

namespace App\Exceptions;

use RuntimeException;

/** Halaman pembayaran Midtrans gagal dibuat (jaringan putus, kunci salah, dll). */
class MidtransException extends RuntimeException {}
