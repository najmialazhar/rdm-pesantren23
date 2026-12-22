@props([
    'position' => 'bottom',
    'perPageOptions' => \App\Shared\Support\TablePaginator::ALLOWED_PER_PAGE,
    'selectId' => 'client-per-page-' . uniqid(),
])

@if ($position === 'top')
    <div
        x-cloak
        x-show="totalFiltered > 0"
        class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs text-base-content/70"
    >
        <div class="inline-flex items-center gap-1.5">
            <label for="{{ $selectId }}" class="text-xs text-base-content/70">Tampilkan</label>
            <select
                id="{{ $selectId }}"
                x-model.number="perPage"
                x-on:change="page = 1"
                class="select select-bordered select-xs w-20 font-medium tabular-nums"
                aria-label="Jumlah entri per halaman"
            >
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
            <span class="text-xs text-base-content/70">entri</span>
        </div>
    </div>
@else
    <div
        x-cloak
        x-show="totalFiltered > 0"
        class="mt-4 flex flex-col gap-3 border-t border-base-300 pt-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <div class="text-xs text-base-content/70">
            Menampilkan
            <span class="font-semibold text-base-content tabular-nums" x-text="pageStart + '–' + pageEnd"></span>
            dari
            <span class="font-semibold text-base-content tabular-nums" x-text="totalFiltered"></span>
            data
        </div>

        <nav x-show="totalPages > 1" aria-label="Navigasi halaman" class="join flex-wrap sm:ml-auto">
            <button
                type="button"
                class="join-item btn btn-xs btn-ghost border border-base-300 bg-base-100"
                x-bind:class="{ 'btn-disabled': currentPage <= 1 }"
                x-bind:disabled="currentPage <= 1"
                x-on:click="if (currentPage > 1) page = currentPage - 1"
                aria-label="Halaman sebelumnya"
            >
                <x-ui.icon name="chevron_left" class="h-3.5 w-3.5" />
                <span class="hidden sm:inline">Sebelumnya</span>
            </button>

            <template x-for="(item, idx) in pageNumbers" :key="idx">
                <span class="contents">
                    <span
                        x-show="item === null"
                        class="join-item btn btn-xs btn-ghost btn-disabled border border-base-300 bg-base-100"
                        aria-hidden="true"
                    >...</span>
                    <button
                        x-show="item !== null"
                        type="button"
                        class="join-item btn btn-xs tabular-nums"
                        x-bind:class="item === currentPage ? 'btn-primary font-semibold' : 'btn-ghost border border-base-300 bg-base-100'"
                        x-on:click="page = item"
                        x-text="item"
                    ></button>
                </span>
            </template>

            <button
                type="button"
                class="join-item btn btn-xs btn-ghost border border-base-300 bg-base-100"
                x-bind:class="{ 'btn-disabled': currentPage >= totalPages }"
                x-bind:disabled="currentPage >= totalPages"
                x-on:click="if (currentPage < totalPages) page = currentPage + 1"
                aria-label="Halaman berikutnya"
            >
                <span class="hidden sm:inline">Berikutnya</span>
                <x-ui.icon name="chevron_right" class="h-3.5 w-3.5" />
            </button>
        </nav>
    </div>
@endif
