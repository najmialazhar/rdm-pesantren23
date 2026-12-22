<?php

namespace App\Shared\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TablePaginator
{
    public const DEFAULT_PER_PAGE = 20;

    /**
     * @var list<int>
     */
    public const ALLOWED_PER_PAGE = [20, 50, 100];

    /**
     * Tentukan jumlah entri per halaman yang valid (default 20, opsi 50 atau 100).
     */
    public static function resolvePerPage(Request $request, string $param = 'per_page'): int
    {
        $requested = $request->integer($param);

        return in_array($requested, self::ALLOWED_PER_PAGE, true)
            ? $requested
            : self::DEFAULT_PER_PAGE;
    }

    /**
     * Paginasi koleksi atau array tanpa memengaruhi query ekspor data penuh.
     *
     * @param  Collection<int|string, mixed>|array<int|string, mixed>  $items
     */
    public static function paginate(
        Collection|array $items,
        Request $request,
        string $pageName = 'page',
        string $perPageParam = 'per_page',
    ): LengthAwarePaginator {
        $collection = $items instanceof Collection ? $items->values() : collect($items)->values();
        $perPage = self::resolvePerPage($request, $perPageParam);
        $currentPage = max(1, $request->integer($pageName, 1));
        $total = $collection->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $resolvedPage = min($currentPage, $lastPage);

        return (new LengthAwarePaginator(
            items: $collection->forPage($resolvedPage, $perPage)->values(),
            total: $total,
            perPage: $perPage,
            currentPage: $resolvedPage,
            options: [
                'path' => $request->url(),
                'pageName' => $pageName,
            ],
        ))->withQueryString();
    }
}
