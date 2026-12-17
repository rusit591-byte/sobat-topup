<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MetodeBayar;
use App\Http\Controllers\Controller;
use App\Http\Resources\GameResource;
use App\Models\Game;
use App\Services\KatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class KatalogController extends Controller
{
    /** GET /api/v1/games: semua game & voucher yang dijual, plus slug yang paling sering dibeli. */
    public function index(KatalogService $katalog): AnonymousResourceCollection
    {
        $games = $katalog->gameDijual();

        return GameResource::collection($games)->additional([
            'populer' => $katalog->populer($games)->pluck('slug'),
        ]);
    }

    /** GET /api/v1/games/{slug}: detail game, nominal (termurah dulu), dan aturan isian. */
    public function show(string $slug): GameResource
    {
        $game = Game::active()->where('slug', $slug)->firstOr(fn () => abort(404, 'Game tidak ditemukan.'));

        $game->load(['produks' => fn ($query) => $query->active()->orderBy('harga_jual')]);

        return new GameResource($game);
    }

    /** GET /api/v1/metode-bayar */
    public function metodeBayar(): JsonResponse
    {
        return response()->json([
            'data' => collect(MetodeBayar::cases())->map(fn (MetodeBayar $metode) => [
                'kode' => $metode->value,
                'nama' => $metode->labelPendek(),
                'nama_lengkap' => $metode->label(),
                'grup' => $metode->grup(),
                'keterangan' => $metode->keterangan(),
            ]),
        ]);
    }
}
