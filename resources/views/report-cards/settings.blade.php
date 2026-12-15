<x-layouts::app title="Pengaturan Cetak">
    @php
        $leftMode = (string) old('print_logo_left_mode', $school->print_logo_left_mode ?? 'none');
        $rightMode = (string) old('print_logo_right_mode', $school->print_logo_right_mode ?? 'default');
        $kopMode = (string) old('print_kop_mode', $school->print_kop_mode ?? 'sync');

        $syncContactParts = array_values(array_filter([
            $school->phone ? 'Telp. ' . $school->phone : null,
            $school->nsm ? 'NSM: ' . $school->nsm : null,
            $school->npsn ? 'NPSN: ' . $school->npsn : null,
        ]));
        $syncLine4 = implode(' • ', $syncContactParts);

        $line1 = (string) old('print_kop_line1', $school->print_kop_line1 ?? 'KEMENTERIAN AGAMA REPUBLIK INDONESIA');
        $customLine2 = (string) old('print_kop_line2', $school->print_kop_line2 ?? $school->name);
        $customLine3 = (string) old('print_kop_line3', $school->print_kop_line3 ?? ($school->address ?? ''));
        $customLine4 = (string) old('print_kop_line4', $school->print_kop_line4 ?? $syncLine4);

        $previewLine2 = $kopMode === 'sync' ? (string) $school->name : ($customLine2 !== '' ? $customLine2 : (string) $school->name);
        $previewLine3 = $kopMode === 'sync' ? (string) ($school->address ?? '') : $customLine3;
        $previewLine4 = $kopMode === 'sync' ? $syncLine4 : $customLine4;

        $defaultLogoUrl = $school->resolvedAppLogoUrl() ?? '';
        $leftCustomUrl = ($school->print_logo_left_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($school->print_logo_left_path))
            ? route('public.media', ['path' => $school->print_logo_left_path], absolute: false)
            : '';
        $rightCustomUrl = ($school->print_logo_right_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($school->print_logo_right_path))
            ? route('public.media', ['path' => $school->print_logo_right_path], absolute: false)
            : '';

        $leftPreviewUrl = match ($leftMode) {
            'custom' => $leftCustomUrl,
            'default' => $defaultLogoUrl,
            default => '',
        };
        $rightPreviewUrl = match ($rightMode) {
            'custom' => $rightCustomUrl,
            'default' => $defaultLogoUrl,
            default => '',
        };
    @endphp

    <div
        class="space-y-4"
        data-print-settings-root
        data-sync-name="{{ $school->name }}"
        data-sync-address="{{ $school->address ?? '' }}"
        data-sync-contact="{{ $syncLine4 }}"
    >

        @if ($activePeriod === null)
            <x-ui.alert variant="warning">Periode akademik aktif belum dikonfigurasi. Silakan atur di menu Lembaga → Pengaturan terlebih dahulu.</x-ui.alert>
        @else
            <form method="POST" action="{{ route('report-cards.settings.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <x-ui.card title="Kop Surat & Logo Global" subtitle="Pengaturan ini berlaku serempak untuk Sampul, Identitas, Nilai, Rapor, Rekap, dan Leger. Data Kepala Madrasah dan Wali Kelas otomatis diambil dari database." icon="account_balance">
                    <div class="rounded-box border border-base-300 bg-base-200/40 p-4">
                        <p class="mb-2 text-xs font-medium text-base-content/60">Pratinjau Kop Surat</p>
                        <div class="flex items-center justify-between gap-4 border-b-2 border-base-content/70 bg-base-100 px-4 py-3">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center">
                                @if ($leftCustomUrl !== '' || $defaultLogoUrl !== '')
                                    <img
                                        data-print-logo-left-img
                                        data-default-src="{{ $defaultLogoUrl }}"
                                        data-custom-src="{{ $leftCustomUrl }}"
                                        src="{{ $leftPreviewUrl !== '' ? $leftPreviewUrl : ($defaultLogoUrl !== '' ? $defaultLogoUrl : $leftCustomUrl) }}"
                                        alt="Logo Kiri"
                                        class="h-16 w-16 object-contain {{ $leftPreviewUrl === '' ? 'hidden' : '' }}"
                                    />
                                @endif
                            </div>
                            <div class="min-w-0 flex-1 text-center">
                                <p data-print-preview-line1 class="text-xs font-bold uppercase text-base-content {{ trim($line1) === '' ? 'hidden' : '' }}">{{ $line1 }}</p>
                                <p data-print-preview-line2 class="text-sm font-bold uppercase text-base-content">{{ $previewLine2 }}</p>
                                <p data-print-preview-line3 class="text-xs italic text-base-content/70 {{ trim($previewLine3) === '' ? 'hidden' : '' }}">{{ $previewLine3 }}</p>
                                <p data-print-preview-line4 class="text-[11px] text-base-content/60 {{ trim($previewLine4) === '' ? 'hidden' : '' }}">{{ $previewLine4 }}</p>
                            </div>
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center">
                                @if ($rightCustomUrl !== '' || $defaultLogoUrl !== '')
                                    <img
                                        data-print-logo-right-img
                                        data-default-src="{{ $defaultLogoUrl }}"
                                        data-custom-src="{{ $rightCustomUrl }}"
                                        src="{{ $rightPreviewUrl !== '' ? $rightPreviewUrl : ($defaultLogoUrl !== '' ? $defaultLogoUrl : $rightCustomUrl) }}"
                                        alt="Logo Kanan"
                                        class="h-16 w-16 object-contain {{ $rightPreviewUrl === '' ? 'hidden' : '' }}"
                                    />
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-2 rounded-box border border-base-300 p-3">
                            <x-ui.select label="Logo Kiri (Kop Surat)" name="print_logo_left_mode">
                                <option value="none" @selected($leftMode === 'none')>Tidak Ditampilkan</option>
                                <option value="default" @selected($leftMode === 'default')>Gunakan Logo Utama Lembaga</option>
                                <option value="custom" @selected($leftMode === 'custom')>Upload Logo Sendiri</option>
                            </x-ui.select>
                            <div data-print-left-upload class="{{ $leftMode === 'custom' ? '' : 'hidden' }}">
                                <x-ui.input label="Upload File Logo Kiri (PNG/JPG/WEBP, maks 2 MB)" name="print_logo_left_file" type="file" accept="image/png,image/jpeg,image/webp" />
                            </div>
                        </div>

                        <div class="space-y-2 rounded-box border border-base-300 p-3">
                            <x-ui.select label="Logo Kanan (Kop & Sampul Utama)" name="print_logo_right_mode">
                                <option value="default" @selected($rightMode === 'default')>Gunakan Logo Utama Lembaga</option>
                                <option value="custom" @selected($rightMode === 'custom')>Upload Logo Sendiri</option>
                                <option value="none" @selected($rightMode === 'none')>Tidak Ditampilkan</option>
                            </x-ui.select>
                            <div data-print-right-upload class="{{ $rightMode === 'custom' ? '' : 'hidden' }}">
                                <x-ui.input label="Upload File Logo Kanan (PNG/JPG/WEBP, maks 2 MB)" name="print_logo_right_file" type="file" accept="image/png,image/jpeg,image/webp" />
                            </div>
                        </div>
                    </div>

                    @if ($defaultLogoUrl === '')
                        <p class="text-xs text-base-content/65">
                            Logo utama lembaga belum diunggah di menu <strong>Profil {{ $school->resolvedInstitutionLabel() }}</strong>. Sebelum diunggah, opsi &ldquo;Gunakan Logo Utama Lembaga&rdquo; tidak menampilkan gambar apa pun pada kop maupun sampul rapor.
                        </p>
                    @endif

                    <div class="grid gap-3 md:grid-cols-2 md:items-end">
                        <x-ui.select label="Sumber Teks Kop Surat" name="print_kop_mode">
                            <option value="sync" @selected($kopMode === 'sync')>Sinkron Otomatis dari Profil Madrasah</option>
                            <option value="custom" @selected($kopMode === 'custom')>Ketik Manual (Kustom)</option>
                        </x-ui.select>
                        <x-ui.input
                            label="Baris 1 Kop (Instansi / Naungan, Opsional)"
                            name="print_kop_line1"
                            :value="$line1"
                            placeholder="Kosongkan jika tidak perlu baris naungan di atas nama madrasah"
                        />
                    </div>

                    <div data-print-kop-sync class="rounded-box border border-base-300 rdm-surface-low p-3 text-xs text-base-content/70 {{ $kopMode === 'sync' ? '' : 'hidden' }}">
                        Mode <strong>Sinkron</strong> aktif: Nama madrasah, alamat, dan kontak otomatis mengikuti menu <strong>Profil Madrasah</strong> ({{ $school->name }}).
                    </div>

                    <div data-print-kop-custom class="grid gap-3 md:grid-cols-2 {{ $kopMode === 'custom' ? '' : 'hidden' }}">
                        <x-ui.input label="Baris 2 Kop (Nama Lembaga Kustom)" name="print_kop_line2" :value="$customLine2" />
                        <x-ui.input label="Baris 3 Kop (Alamat Kustom)" name="print_kop_line3" :value="$customLine3" />
                        <x-ui.input label="Baris 4 Kop (Kontak / NSM / NPSN, Opsional)" name="print_kop_line4" :value="$customLine4" />
                    </div>

                    <div class="grid gap-3 md:grid-cols-2">
                        <x-ui.input label="Kabupaten / Kota (Bawah Sampul)" name="print_cover_regency" :value="old('print_cover_regency', $school->print_cover_regency)" placeholder="Contoh: KABUPATEN BANDUNG" />
                        <x-ui.input label="Provinsi (Bawah Sampul)" name="print_cover_province" :value="old('print_cover_province', $school->print_cover_province)" placeholder="Contoh: PROVINSI JAWA BARAT" />
                    </div>
                </x-ui.card>

                <x-ui.card title="Titimangsa & Label Tanda Tangan" subtitle="Pilih tanggal pembagian rapor melalui kalender dan sesuaikan label jabatan pada seluruh lembar cetak" icon="calendar">
                    <div class="grid gap-3 md:grid-cols-2">
                        <x-ui.input label="Tempat Cetak (Titimangsa)" name="report_place" :value="old('report_place', $school->resolvePrintReportPlace($activePeriod))" required />
                        <x-ui.input label="Tanggal Pembagian Rapor" name="report_date" type="date" :value="old('report_date', $activePeriod->report_date?->format('Y-m-d'))" hint="Otomatis diformat tanggal Indonesia (contoh: 19 Desember 2026)" />
                        <x-ui.input label="Teks Pengantar TTD Pimpinan" name="print_sign_intro" :value="old('print_sign_intro', $school->printSetting('print_sign_intro'))" placeholder="Mengetahui" />
                        <x-ui.input label="Label Jabatan Pimpinan" name="print_headmaster_label" :value="old('print_headmaster_label', $school->printSetting('print_headmaster_label'))" placeholder="Kepala Madrasah" />
                        <x-ui.input label="Label Wali Kelas" name="print_homeroom_label" :value="old('print_homeroom_label', $school->printSetting('print_homeroom_label'))" placeholder="Wali Kelas" />
                        <x-ui.input label="Label Orang Tua / Wali" name="print_parent_label" :value="old('print_parent_label', $school->printSetting('print_parent_label'))" placeholder="Orang Tua/Wali" />
                        <x-ui.input label="Awalan Nomor Pegawai" name="print_id_prefix" :value="old('print_id_prefix', $school->printSetting('print_id_prefix'))" placeholder="NIP. / NUPTK. / NIY." />
                        <x-ui.select label="Ukuran Kertas Cetak" name="print_paper_size" hint="Pilih sesuai kertas yang dipasang di printer">
                            @php($selectedPaper = old('print_paper_size', $school->resolvedPaperSize()))
                            <option value="f4" @selected($selectedPaper === 'f4')>F4 / Folio (215 × 330 mm)</option>
                            <option value="a4" @selected($selectedPaper === 'a4')>A4 (210 × 297 mm)</option>
                        </x-ui.select>
                        <x-ui.input label="Batas Peringkat Ditampilkan di Rapor" name="top_rank_limit" type="number" min="1" max="50" :value="old('top_rank_limit', $activePeriod->top_rank_limit)" hint="Contoh: 5 berarti peringkat 1-5 ditampilkan" required />
                        <x-ui.input label="Teks Watermark Nilai/Rapor (Opsional)" name="watermark_text" :value="old('watermark_text', $activePeriod->watermark_text)" />
                    </div>

                    <div class="flex flex-wrap gap-4 pt-1">
                        <x-ui.checkbox name="show_watermark" label="Tampilkan watermark teks pada halaman cetak rapor" :checked="(bool) old('show_watermark', $activePeriod->show_watermark)" />
                        <x-ui.checkbox name="print_show_attachment_watermark" label="Tampilkan logo watermark pada halaman Lampiran Rapor" :checked="(bool) old('print_show_attachment_watermark', $school->print_show_attachment_watermark ?? true)" />
                    </div>
                </x-ui.card>

                <details class="collapse collapse-arrow rounded-box border border-base-300 bg-base-100">
                    <summary class="collapse-title text-sm font-semibold">
                        Kustomisasi Judul & Label Dokumen (Opsional)
                    </summary>
                    <div class="collapse-content space-y-3 pt-1">
                        <p class="text-xs text-base-content/60">Biarkan standar jika tidak perlu mengubah judul masing-masing lembar cetak.</p>
                        <div class="grid gap-3 md:grid-cols-2">
                            <x-ui.input label="Judul Utama Sampul" name="print_cover_title" :value="old('print_cover_title', $school->printSetting('print_cover_title'))" />
                            <x-ui.input label="Subjudul Jenjang Sampul" name="print_cover_subtitle" :value="old('print_cover_subtitle', $school->printSetting('print_cover_subtitle'))" />
                            <x-ui.input label="Judul Halaman Identitas" name="print_biodata_title" :value="old('print_biodata_title', $school->printSetting('print_biodata_title'))" />
                            <x-ui.input label="Judul Halaman Nilai & Rapor" name="print_grades_title" :value="old('print_grades_title', $school->printSetting('print_grades_title'))" />
                            <x-ui.input label="Judul Halaman Rekap" name="print_recap_title" :value="old('print_recap_title', $school->printSetting('print_recap_title'))" />
                            <x-ui.input label="Label Fase Kurikulum" name="print_phase" :value="old('print_phase', $school->printSetting('print_phase'))" placeholder="D" />
                        </div>
                    </div>
                </details>

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-box border border-base-300 bg-base-100 p-4">
                    <x-ui.button type="submit" name="reset_defaults" value="1" variant="ghost" size="sm">
                        Kembalikan ke Standar Default
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary" size="sm" icon="save">
                        Simpan Pengaturan Cetak
                    </x-ui.button>
                </div>
            </form>
        @endif
    </div>

    <script>
        (function () {
            function initPrintSettings() {
                var root = document.querySelector('[data-print-settings-root]');
                if (!root || root.dataset.printSettingsBound === '1') {
                    return;
                }
                root.dataset.printSettingsBound = '1';

                var leftSelect = root.querySelector('select[name="print_logo_left_mode"]');
                var rightSelect = root.querySelector('select[name="print_logo_right_mode"]');
                var kopSelect = root.querySelector('select[name="print_kop_mode"]');
                var leftUpload = root.querySelector('[data-print-left-upload]');
                var rightUpload = root.querySelector('[data-print-right-upload]');
                var kopSyncNote = root.querySelector('[data-print-kop-sync]');
                var kopCustomBox = root.querySelector('[data-print-kop-custom]');

                var leftImg = root.querySelector('[data-print-logo-left-img]');
                var rightImg = root.querySelector('[data-print-logo-right-img]');

                var line1Input = root.querySelector('input[name="print_kop_line1"]');
                var line2Input = root.querySelector('input[name="print_kop_line2"]');
                var line3Input = root.querySelector('input[name="print_kop_line3"]');
                var line4Input = root.querySelector('input[name="print_kop_line4"]');

                var preview1 = root.querySelector('[data-print-preview-line1]');
                var preview2 = root.querySelector('[data-print-preview-line2]');
                var preview3 = root.querySelector('[data-print-preview-line3]');
                var preview4 = root.querySelector('[data-print-preview-line4]');

                function toggleLogo(select, uploadEl, imgEl) {
                    if (!select) {
                        return;
                    }
                    var mode = select.value;
                    if (uploadEl) {
                        uploadEl.classList.toggle('hidden', mode !== 'custom');
                    }
                    if (imgEl) {
                        var defaultSrc = imgEl.dataset.defaultSrc || '';
                        var customSrc = imgEl.dataset.customSrc || '';
                        var activeSrc = mode === 'custom' ? customSrc : (mode === 'default' ? defaultSrc : '');
                        if (activeSrc) {
                            imgEl.src = activeSrc;
                        }
                        imgEl.classList.toggle('hidden', !activeSrc);
                    }
                }

                function setPreviewLine(el, value, alwaysShow) {
                    if (!el) {
                        return;
                    }
                    var text = value || '';
                    el.textContent = text;
                    if (!alwaysShow) {
                        el.classList.toggle('hidden', text.trim() === '');
                    }
                }

                function syncKopPreview() {
                    if (!kopSelect) {
                        return;
                    }
                    var mode = kopSelect.value;
                    if (kopSyncNote) {
                        kopSyncNote.classList.toggle('hidden', mode !== 'sync');
                    }
                    if (kopCustomBox) {
                        kopCustomBox.classList.toggle('hidden', mode !== 'custom');
                    }

                    var syncName = root.dataset.syncName || '';
                    var syncAddress = root.dataset.syncAddress || '';
                    var syncContact = root.dataset.syncContact || '';

                    setPreviewLine(preview1, line1Input ? line1Input.value : '', false);
                    setPreviewLine(preview2, mode === 'sync' ? syncName : ((line2Input && line2Input.value) || syncName), true);
                    setPreviewLine(preview3, mode === 'sync' ? syncAddress : (line3Input ? line3Input.value : ''), false);
                    setPreviewLine(preview4, mode === 'sync' ? syncContact : (line4Input ? line4Input.value : ''), false);
                }

                if (leftSelect) {
                    leftSelect.addEventListener('change', function () { toggleLogo(leftSelect, leftUpload, leftImg); });
                }
                if (rightSelect) {
                    rightSelect.addEventListener('change', function () { toggleLogo(rightSelect, rightUpload, rightImg); });
                }
                if (kopSelect) {
                    kopSelect.addEventListener('change', syncKopPreview);
                }
                [line1Input, line2Input, line3Input, line4Input].forEach(function (input) {
                    if (input) {
                        input.addEventListener('input', syncKopPreview);
                    }
                });

                toggleLogo(leftSelect, leftUpload, leftImg);
                toggleLogo(rightSelect, rightUpload, rightImg);
                syncKopPreview();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initPrintSettings);
            } else {
                initPrintSettings();
            }
            document.addEventListener('livewire:navigated', initPrintSettings);
        })();
    </script>
</x-layouts::app>
