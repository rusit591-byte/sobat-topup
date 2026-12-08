<?php

namespace App\Policies;

use App\Models\Transaksi;
use App\Models\User;

class TransaksiPolicy
{
    /** Daftar riwayat: semua user login boleh (isi daftar difilter per pemilik di controller). */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Pemilik transaksi atau admin. */
    public function view(User $user, Transaksi $transaksi): bool
    {
        return $user->isAdmin() || $transaksi->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Override manual status pembayaran/pesanan: khusus admin. */
    public function overrideStatus(User $user, Transaksi $transaksi): bool
    {
        return $user->isAdmin();
    }

    /** Catatan/komplain: pemilik transaksi atau admin. */
    public function addCatatan(User $user, Transaksi $transaksi): bool
    {
        return $this->view($user, $transaksi);
    }

    /** Transaksi = catatan keuangan, tidak boleh dihapus oleh siapa pun (termasuk admin). */
    public function delete(User $user, Transaksi $transaksi): bool
    {
        return false;
    }
}
