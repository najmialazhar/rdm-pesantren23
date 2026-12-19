<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('pdf.partials.document-title', ['documentType' => 'Lampiran Rapor'])
    @include('pdf.partials.f4-styles')
    @php
        $paperSize = $school->resolvedPaperSize();
        $isA4 = $paperSize === 'a4';
    @endphp
    <style>
        .guide-list {
            margin: 8px 0 0;
            padding-left: 20px;
            font-size: 10.5pt;
            line-height: 1.55;
        }
        .guide-list li {
            margin-bottom: 4px;
        }
        .bg-seal {
            position: absolute;
            top: 42%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 240px;
            height: 240px;
            opacity: 0.08;
            pointer-events: none;
            object-fit: contain;
        }
        .title-lined {
            text-align: center;
            font-size: 11.5pt;
            font-weight: 700;
            text-transform: uppercase;
            padding-bottom: 6px;
            margin-bottom: 12px;
            border-bottom: 3px double #000;
        }
    </style>
</head>
<body>
    @php
        $kopLines = $school->resolvedKopLines();
        $watermarkLogoUrl = $school->attachmentWatermarkUrl();
        $headmasterLabel = $school->printSetting('print_headmaster_label');
        $parentLabel = $school->printSetting('print_parent_label');
    @endphp

    <div class="no-print">
        <span>Cetak Lampiran Rapor {{ strtoupper($paperSize) }} (3 halaman per santri)</span>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    @foreach ($packets as $packet)
        @php($student = $packet['student'])

        {{-- Halaman 1: Petunjuk Pengisian --}}
        <div class="sheet page-break">
            @if ($watermarkLogoUrl)
                <img src="{{ $watermarkLogoUrl }}" alt="" class="bg-seal" />
            @endif

            <div class="title-lined">PETUNJUK PENGISIAN</div>

            <p style="font-size: 10.5pt; line-height: 1.55; margin: 0 0 8px;">
                Buku laporan hasil belajar memuat catatan perkembangan akademik dan kepribadian santri selama menempuh pendidikan di {{ $kopLines['line2'] }}. Ketentuan pengisian dokumen rapor adalah sebagai berikut:
            </p>

            <ol type="a" class="guide-list">
                <li>Identitas madrasah dicantumkan sesuai data resmi lembaga penyelenggara pendidikan.</li>
                <li>Biodata peserta didik dilengkapi secara akurat sesuai dokumen kependudukan dan buku induk santri.</li>
                <li>Lembar identitas peserta didik dilengkapi dengan pas foto berwarna ukuran 3 x 4 cm.</li>
                <li>Kolom nilai akhir mata pelajaran diisi menggunakan bilangan bulat pada rentang 0 sampai 100.</li>
                <li>Kolom capaian kompetensi diisi dengan deskripsi ringkas bernada positif dan membangun.</li>
                <li>Predikat ekstrakurikuler diisi sesuai kriteria penilaian madrasah disertai uraian keaktifan santri.</li>
                <li>Jenis kegiatan ekstrakurikuler mencantumkan aktivitas akademik maupun non-akademik yang diikuti santri.</li>
                <li>Kolom prestasi mencatat capaian perlombaan atau penghargaan beserta tingkat penyelenggaraannya.</li>
                <li>Bagian ketidakhadiran diisi akumulasi jumlah hari sakit, izin, dan tanpa keterangan dalam satu semester.</li>
                <li>Catatan wali kelas berisi arahan pembinaan untuk santri dan komunikasi dengan orang tua.</li>
                <li>Kolom tanggapan orang tua/wali disediakan sebagai umpan balik resmi terhadap capaian belajar santri.</li>
            </ol>

            @include('pdf.partials.sheet-footer', ['page' => 1, 'label' => 'Lampiran ' . $student->name])
        </div>

        {{-- Halaman 2: Keterangan Pindah Madrasah (Keluar) --}}
        <div class="sheet page-break">
            @if ($watermarkLogoUrl)
                <img src="{{ $watermarkLogoUrl }}" alt="" class="bg-seal" />
            @endif

            <div class="title-lined">KETERANGAN PINDAH MADRASAH</div>

            <table class="meta" style="margin-bottom: 10px;">
                <tr><td style="width: 15%;">Nama</td><td style="width: 2%;">:</td><td class="font-bold">{{ strtoupper($student->name) }}</td></tr>
                <tr><td>NIS</td><td>:</td><td>{{ $student->nis ?: '-' }}</td></tr>
                <tr><td>NISN</td><td>:</td><td>{{ $student->nisn ?? '-' }}</td></tr>
            </table>

            <table class="grid">
                <thead>
                    <tr>
                        <th colspan="4">Keluar</th>
                    </tr>
                    <tr>
                        <th style="width: 17%;">Tanggal</th>
                        <th style="width: 18%;">Kelas yang ditinggalkan</th>
                        <th style="width: 34%;">Sebab-sebab Keluar atau Atas Permintaan (Tertulis)</th>
                        <th style="width: 31%;">Tanda Tangan {{ $headmasterLabel }}, Stempel Madrasah, dan Tanda Tangan {{ $parentLabel }}</th>
                    </tr>
                </thead>
                <tbody>
                    @for ($rowIdx = 0; $rowIdx < 3; $rowIdx++)
                        <tr>
                            <td style="height: {{ $isA4 ? 136 : 155 }}px;"></td>
                            <td></td>
                            <td></td>
                            <td style="vertical-align: top; font-size: {{ $isA4 ? '8.5pt' : '9pt' }}; padding: {{ $isA4 ? '6px' : '8px' }};">
                                ....................................................<br>
                                {{ $headmasterLabel }}
                                <div style="height: {{ $isA4 ? 26 : 36 }}px;"></div>
                                ....................................................<br>
                                {{ $parentLabel }}
                                <div style="height: {{ $isA4 ? 24 : 32 }}px;"></div>
                                ....................................................
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            @include('pdf.partials.sheet-footer', ['page' => 2, 'label' => 'Lampiran ' . $student->name])
        </div>

        {{-- Halaman 3: Keterangan Pindah Madrasah (Masuk) --}}
        <div class="sheet {{ ! $loop->last ? 'page-break' : '' }}">
            @if ($watermarkLogoUrl)
                <img src="{{ $watermarkLogoUrl }}" alt="" class="bg-seal" />
            @endif

            <div class="title-lined">KETERANGAN PINDAH MADRASAH</div>

            <table class="meta" style="margin-bottom: 10px;">
                <tr><td style="width: 15%;">Nama</td><td style="width: 2%;">:</td><td class="font-bold">{{ strtoupper($student->name) }}</td></tr>
                <tr><td>NIS</td><td>:</td><td>{{ $student->nis ?: '-' }}</td></tr>
                <tr><td>NISN</td><td>:</td><td>{{ $student->nisn ?? '-' }}</td></tr>
            </table>

            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 6%;">No</th>
                        <th colspan="3">Masuk</th>
                    </tr>
                </thead>
                <tbody>
                    @for ($rowIdx = 0; $rowIdx < 3; $rowIdx++)
                        <tr>
                            <td style="vertical-align: top; text-align: center; line-height: {{ $isA4 ? '1.75' : '1.85' }}; padding: {{ $isA4 ? '6px 4px' : '8px 4px' }};">
                                1<br>2<br>3<br>4<br>5
                            </td>
                            <td style="width: 30%; vertical-align: top; line-height: {{ $isA4 ? '1.75' : '1.85' }}; padding: {{ $isA4 ? '6px' : '8px' }};">
                                Nama Peserta Didik<br>
                                Nomor Induk<br>
                                Nama Madrasah<br>
                                Masuk di Madrasah ini: Tanggal<br>
                                Tahun Pelajaran
                            </td>
                            <td style="width: 31%; vertical-align: top; line-height: {{ $isA4 ? '1.75' : '1.85' }}; padding: {{ $isA4 ? '6px' : '8px' }};">
                                : .................................<br>
                                : .................................<br>
                                : .................................<br>
                                : .................................<br>
                                : .................................
                            </td>
                            <td style="width: 33%; vertical-align: top; font-size: {{ $isA4 ? '8.5pt' : '9pt' }}; padding: {{ $isA4 ? '6px' : '8px' }};">
                                ....................................................<br>
                                {{ $headmasterLabel }}
                                <div style="height: {{ $isA4 ? 62 : 82 }}px;"></div>
                                ....................................................
                            </td>
                        </tr>
                    @endfor
                </tbody>
            </table>

            @include('pdf.partials.sheet-footer', ['page' => 3, 'label' => 'Lampiran ' . $student->name])
        </div>
    @endforeach
</body>
</html>
