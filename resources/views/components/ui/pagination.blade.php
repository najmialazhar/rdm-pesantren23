@props([
    'paginator',
    'position' => 'bottom',
    'pageName' => 'page',
    'perPageParam' => 'per_page',
    'perPageOptions' => \App\Shared\Support\TablePaginator::ALLOWED_PER_PAGE,
])

@if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $paginator->total() > 0)
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $selectId = 'per-page-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $perPageParam);

        $preservedQuery = collect(request()->query())
            ->except([$pageName, $perPageParam])
            ->filter(static fn ($value): bool => is_scalar($value) && (string) $value !== '')
            ->all();

        $pages = [];
        if ($lastPage <= 7) {
            $pages = range(1, $lastPage);
        } else {
            $windowStart = max(2, min($currentPage - 1, $lastPage - 3));
            $windowEnd = min($lastPage - 1, max($currentPage + 1, 4));

            $pages[] = 1;
            if ($windowStart > 2) {
                $pages[] = null;
            }
            for ($p = $windowStart; $p <= $windowEnd; $p++) {
                $pages[] = $p;
            }
            if ($windowEnd < $lastPage - 1) {
                $pages[] = null;
            }
            $pages[] = $lastPage;
        }
    @endphp

    @if ($position === 'top')
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs text-base-content/70">
            <form method="GET" action="{{ url()->current() }}" class="inline-flex items-center gap-1.5">
                @foreach ($preservedQuery as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}" />
                @endforeach
                <label for="{{ $selectId }}" class="text-xs text-base-content/70">Tampilkan</label>
                <select
                    id="{{ $selectId }}"
                    name="{{ $perPageParam }}"
                    onchange="this.form.submit()"
                    class="select select-bordered select-xs w-20 font-medium tabular-nums"
                    aria-label="Jumlah entri per halaman"
                >
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($paginator->perPage() === (int) $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <span class="text-xs text-base-content/70">entri</span>
            </form>
        </div>
    @else
        <div class="mt-4 flex flex-col gap-3 border-t border-base-300 pt-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="text-xs text-base-content/70">
                Menampilkan
                <span class="font-semibold text-base-content tabular-nums">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
                dari
                <span class="font-semibold text-base-content tabular-nums">{{ $paginator->total() }}</span>
                data
            </div>

            @if ($paginator->hasPages())
                <nav aria-label="Navigasi halaman" class="join flex-wrap sm:ml-auto">
                    @if ($paginator->onFirstPage())
                        <span class="join-item btn btn-xs btn-ghost btn-disabled" aria-disabled="true" aria-label="Halaman sebelumnya">
                            <x-ui.icon name="chevron_left" class="h-3.5 w-3.5" />
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" class="join-item btn btn-xs btn-ghost border border-base-300 bg-base-100" aria-label="Halaman sebelumnya">
                            <x-ui.icon name="chevron_left" class="h-3.5 w-3.5" />
                            <span class="hidden sm:inline">Sebelumnya</span>
                        </a>
                    @endif

                    @foreach ($pages as $pageNumber)
                        @if ($pageNumber === null)
                            <span class="join-item btn btn-xs btn-ghost btn-disabled border border-base-300 bg-base-100" aria-hidden="true">...</span>
                        @elseif ($pageNumber === $currentPage)
                            <span class="join-item btn btn-xs btn-primary font-semibold tabular-nums" aria-current="page">{{ $pageNumber }}</span>
                        @else
                            <a href="{{ $paginator->url($pageNumber) }}" class="join-item btn btn-xs btn-ghost border border-base-300 bg-base-100 tabular-nums">{{ $pageNumber }}</a>
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" class="join-item btn btn-xs btn-ghost border border-base-300 bg-base-100" aria-label="Halaman berikutnya">
                            <span class="hidden sm:inline">Berikutnya</span>
                            <x-ui.icon name="chevron_right" class="h-3.5 w-3.5" />
                        </a>
                    @else
                        <span class="join-item btn btn-xs btn-ghost btn-disabled" aria-disabled="true" aria-label="Halaman berikutnya">
                            <span class="hidden sm:inline">Berikutnya</span>
                            <x-ui.icon name="chevron_right" class="h-3.5 w-3.5" />
                        </span>
                    @endif
                </nav>
            @endif
        </div>
    @endif
@endif
