<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'nama' => $this->name,
            'email' => $this->email,
            'bergabung_pada' => $this->created_at?->toIso8601String(),
        ];
    }
}
