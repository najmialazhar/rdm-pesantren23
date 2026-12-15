<?php

use App\Modules\ReportCards\Support\PdfPageChunker;

it('menjaga tetap 1 halaman selama jumlah baris tidak melebihi batas satu halaman', function () {
    $rows = collect(range(1, 15));
    $chunks = PdfPageChunker::chunkFillFirst($rows, singlePageLimit: 15, maxFirstPage: 20, maxMiddlePage: 23, maxLastPage: 18, minLastPage: 5);

    expect($chunks)->toHaveCount(1)
        ->and($chunks[0]->count())->toBe(15);
});

it('mengisi halaman pertama secara penuh dan menyisakan minimal 5 baris pada halaman terakhir tanpa membagi rata setengah-setengah', function () {
    // 20 baris: tidak jadi 10+10, tidak jadi 19+1, melainkan 15+5
    $chunks20 = PdfPageChunker::chunkFillFirst(collect(range(1, 20)), 15, 20, 23, 18, 5);
    expect(array_map(static fn ($c) => $c->count(), $chunks20))->toBe([15, 5]);

    // 16 baris (> 15): sisa minimal 5 di halaman terakhir -> 11+5 (bukan 16+TTD doang)
    $chunks16 = PdfPageChunker::chunkFillFirst(collect(range(1, 16)), 15, 20, 23, 18, 5);
    expect(array_map(static fn ($c) => $c->count(), $chunks16))->toBe([11, 5]);

    // 30 baris: isi penuh halaman 1 (20 baris), sisanya 10 baris di halaman 2
    $chunks30 = PdfPageChunker::chunkFillFirst(collect(range(1, 30)), 15, 20, 23, 18, 5);
    expect(array_map(static fn ($c) => $c->count(), $chunks30))->toBe([20, 10]);

    // 38 baris: isi penuh halaman 1 (20 baris) + halaman 2 penuh (18 baris <= maxLastPage)
    $chunks38 = PdfPageChunker::chunkFillFirst(collect(range(1, 38)), 15, 20, 23, 18, 5);
    expect(array_map(static fn ($c) => $c->count(), $chunks38))->toBe([20, 18]);

    // 40 baris: tidak nanggung di halaman 3 -> 20 + 15 + 5
    $chunks40 = PdfPageChunker::chunkFillFirst(collect(range(1, 40)), 15, 20, 23, 18, 5);
    expect(array_map(static fn ($c) => $c->count(), $chunks40))->toBe([20, 15, 5]);
});
