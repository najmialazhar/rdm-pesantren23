@php
    $activeLevels = \App\Modules\Academic\Support\EducationLevel::currentGrades();
    $selectedLevels = old('grade_levels', $initialLevels ?? $activeLevels);
    $selectedLevels = is_array($selectedLevels) ? array_values($selectedLevels) : $activeLevels;
    $initialKkms = [];
    foreach ($activeLevels as $level) {
        $initialKkms[$level] = (int) old("kkm_by_level.{$level}", $kkmMap[$level] ?? 75);
    }
@endphp

<div
    class="space-y-2 rounded-box border border-base-300 rdm-surface-low p-3"
    x-data="{
        allLevels: @js($activeLevels),
        selected: @js($selectedLevels),
        kkms: @js($initialKkms),
        syncAllKkm() {
            const first = this.selected[0] ?? this.allLevels[0] ?? 'VII';
            const value = this.kkms[first] ?? 75;
            this.allLevels.forEach((lvl) => {
                this.kkms[lvl] = value;
            });
        }
    }"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs font-semibold text-base-content">Tingkat Kelas &amp; KKM</span>
        <x-ui.button type="button" variant="ghost" size="xs" @click="syncAllKkm()">Samakan KKM</x-ui.button>
    </div>

    <div class="grid gap-2 sm:grid-cols-3">
        @foreach ($activeLevels as $level)
            <div
                class="flex flex-col gap-2 rounded-box border border-base-300 bg-base-100 p-2.5 transition-opacity"
                :class="selected.includes('{{ $level }}') ? 'opacity-100' : 'opacity-55'"
            >
                <x-ui.checkbox
                    name="grade_levels[]"
                    value="{{ $level }}"
                    label="Kelas {{ $level }}"
                    :checked="in_array($level, $selectedLevels, true)"
                    x-model="selected"
                />
                <x-ui.input
                    label="KKM {{ $level }}"
                    name="kkm_by_level[{{ $level }}]"
                    type="number"
                    size="xs"
                    min="0"
                    max="100"
                    :value="$initialKkms[$level]"
                    x-model="kkms['{{ $level }}']"
                    x-bind:disabled="!selected.includes('{{ $level }}')"
                />
            </div>
        @endforeach
    </div>
    <p class="text-xs text-base-content/60">Centang tingkat yang memakai mapel ini. KKM bisa sama atau berbeda per tingkat.</p>
</div>
