<?php

namespace App\Modules\ReportCards\Support;

use Illuminate\Support\Collection;

class PdfPageChunker
{
    /**
     * Bagi daftar baris ke halaman-halaman cetak dengan memenuhi halaman awal terlebih dahulu,
     * sambil menjamin halaman terakhir selalu terisi minimal `$minLastPage` baris bersama tanda tangan.
     *
     * @param  Collection<int, mixed>  $rows
     * @return list<Collection<int, mixed>>
     */
    public static function chunkFillFirst(
        Collection $rows,
        int $singlePageLimit,
        int $maxFirstPage,
        int $maxMiddlePage,
        int $maxLastPage,
        int $minLastPage = 5,
    ): array {
        $values = $rows->values();
        $total = $values->count();

        if ($total <= $singlePageLimit) {
            return [$values];
        }

        $chunks = [];
        $offset = 0;
        $remaining = $total;

        while ($remaining > $maxLastPage || ($chunks === [] && $remaining > $singlePageLimit)) {
            $capacity = $chunks === [] ? $maxFirstPage : $maxMiddlePage;
            $take = min($capacity, max(1, $remaining - $minLastPage));
            $chunks[] = $values->slice($offset, $take)->values();
            $offset += $take;
            $remaining -= $take;
        }

        $chunks[] = $values->slice($offset)->values();

        return $chunks;
    }
}
