<?php

namespace App\Modules\System\Identity\Http\Resources;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TokenResource extends JsonResource
{
    public static function page(LengthAwarePaginator $page, Request $request): array
    {
        $page->appends($request->only('per_page'));

        return ['data' => self::collection($page->items())->resolve($request),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
            'links' => ['prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()]];
    }

    public function toArray(Request $request): array
    {
        return ['id' => (string) $this->id, 'name' => $this->name, 'abilities' => $this->abilities,
            'created_at' => $this->created_at?->utc()->toIso8601String(), 'last_used_at' => $this->last_used_at?->utc()->toIso8601String(),
            'expires_at' => $this->expires_at?->utc()->toIso8601String(), 'is_expired' => $this->expires_at?->isPast() ?? false];
    }
}
