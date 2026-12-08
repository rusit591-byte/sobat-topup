<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCatatanRequest;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;

/** Catatan / komplain pada transaksi. Dipakai pembeli dan admin (dicek lewat Policy). */
class CatatanController extends Controller
{
    public function store(StoreCatatanRequest $request, Transaksi $transaksi): RedirectResponse
    {
        $transaksi->catatanTransaksis()->create([
            'user_id' => $request->user()->id,
            'isi_catatan' => $request->validated('isi_catatan'),
        ]);

        return back()->with('status', 'Catatan terkirim.');
    }
}
