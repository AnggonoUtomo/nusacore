<?php

namespace App\Core\Api;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PaginatedRead
{
    public static function for(LengthAwarePaginator $page, callable $present): array
    {
        return ['data' => $page->getCollection()->map($present)->values()->all(),
            'meta' => ['current_page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage()],
            'links' => ['first' => $page->url(1), 'last' => $page->url($page->lastPage()), 'prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()]];
    }
}
