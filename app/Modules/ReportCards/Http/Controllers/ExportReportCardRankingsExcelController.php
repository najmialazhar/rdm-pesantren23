<?php

namespace App\Modules\ReportCards\Http\Controllers;

use App\Modules\Academic\Models\Classroom;
use App\Modules\ReportCards\Actions\AuthorizeReportCardRankingAction;
use App\Modules\ReportCards\Queries\RankingQuery;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportReportCardRankingsExcelController
{
    public function __invoke(
        Request $request,
        RankingQuery $query,
        AuthorizeReportCardRankingAction $authorizer,
    ): StreamedResponse {
        $requestedScope = $request->string('cakupan')->trim()->value() ?: 'kelas';
        $periodId = $request->integer('periode') ?: null;
        $gradeLevel = $request->string('tingkat')->trim()->value() ?: null;
        $classroomId = $request->integer('kelas') ?: null;
        $search = $request->string('q')->trim()->value() ?: null;

        $requestedClassroom = $classroomId !== null ? Classroom::query()->findOrFail($classroomId) : null;
        $authorizer->execute($request->user(), $requestedScope, $requestedClassroom);

        $data = $query->get(
            $request->user(),
            $requestedScope,
            $gradeLevel,
            $classroomId,
            $search,
            $periodId,
        );

        if ($requestedScope !== 'paralel' && $data['classroom'] !== null) {
            $authorizer->execute($request->user(), 'kelas', $data['classroom']);
        }

        $isParallel = $data['scope'] === 'paralel';
        $scopeSlug = $isParallel
            ? 'Paralel-Tingkat-'.preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $data['selectedGradeLevel'])
            : preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($data['classroom']?->name ?? 'Kelas'));

        $filename = "Peringkat-{$scopeSlug}.xlsx";
        $headers = ['Peringkat', 'Status Seri', 'NIS', 'NISN', 'Nama Santri', 'L/P', 'Kelas', 'Mapel Dinilai', 'Total Nilai', 'Rata-rata', 'S/I/A', 'Status Rapor'];

        $topLimit = (int) ($data['summary']['top_limit'] ?? 5);
        $rows = [];
        foreach ($data['filteredRows'] as $row) {
            $student = $row['student'];
            $rows[] = [
                $row['rank'],
                $row['is_tied'] ? 'Seri' : '-',
                $student->nis ?? '',
                $student->nisn ?? '',
                strtoupper((string) $student->name),
                $student->gender ?? '',
                $row['classroom']?->name ?? '-',
                $row['graded_count'].'/'.$row['subject_count'],
                $row['total'],
                $row['avg'],
                $row['sia'],
                $row['show_rank'] ? "Tampil di Rapor (Top {$topLimit})" : "Di luar {$topLimit} besar",
            ];
        }

        $titleScope = $isParallel
            ? "TINGKAT {$data['selectedGradeLevel']} (PARALEL)"
            : 'KELAS '.strtoupper((string) ($data['classroom']?->name ?? ''));
        $periodLabel = $data['activePeriod']?->label() ?? '';
        $subtitle = $isParallel
            ? "Periode {$periodLabel} • {$data['summary']['classrooms_count']} rombel • Batas Rapor Top {$topLimit}"
            : "Periode {$periodLabel} • Wali Kelas: ".($data['classroom']?->homeroomTeacher?->name ?? '—')." • Batas Rapor Top {$topLimit}";

        return XlsxWorkbook::download(
            filename: $filename,
            title: "DAFTAR PERINGKAT {$titleScope} — {$data['school']->name}",
            subtitle: $subtitle,
            headers: $headers,
            rows: $rows,
            emptyBorderedRows: 0,
            textColumns: [2, 3],
        );
    }
}
