<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Kegagalan PERMANEN dari supplier (mis. ID akun game tidak ditemukan).
 * Mengulang job tidak akan membantu, jadi job langsung ditandai gagal.
 */
class TopUpGagalException extends RuntimeException {}
