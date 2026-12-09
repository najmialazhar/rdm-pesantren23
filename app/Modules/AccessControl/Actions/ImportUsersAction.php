<?php

namespace App\Modules\AccessControl\Actions;

use App\Models\User;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImportUsersAction
{
    /** @var array<int, list<string>> */
    private const EXPECTED_HEADER_PREFIXES = [
        0 => ['nama lengkap'],
        1 => ['alamat email'],
        2 => ['nuptk'],
        3 => ['nik'],
        4 => ['status aktif', 'aktif'],
    ];

    /** @var array<string, array{label: string, max: int}> */
    private const STRING_LIMITS = [
        'name' => ['label' => 'Nama Lengkap', 'max' => 255],
        'email' => ['label' => 'Alamat Email', 'max' => 255],
        'nuptk' => ['label' => 'NUPTK', 'max' => 30],
        'nik' => ['label' => 'NIK', 'max' => 20],
    ];

    public function __construct(private readonly RecordActivityAction $activity) {}

    /**
     * Impor akun guru/staf secara massal dari file Excel/CSV tanpa menimpa peran yang sudah ada.
     *
     * @return array{created: int, updated: int}
     */
    public function execute(string $filePath, ?string $extension, ?User $actor = null): array
    {
        $rows = XlsxWorkbook::readRows($filePath, $extension);
        $headerIdx = XlsxWorkbook::detectHeaderRowIndex($rows, ['Nama Lengkap', 'Alamat Email']);

        if ($headerIdx === null) {
            throw ValidationException::withMessages([
                'excel_file' => 'Header template tidak dikenali. Pastikan menggunakan template Excel resmi Data Guru & Akun.',
            ]);
        }

        $this->assertTemplateHeaderOrder($rows[$headerIdx]);

        $dataRows = array_slice($rows, $headerIdx + 1);
        $parsedRows = [];

        foreach ($dataRows as $offset => $row) {
            $rowNumber = $headerIdx + $offset + 2;
            $name = trim((string) ($row[0] ?? ''));
            $email = Str::lower(trim((string) ($row[1] ?? '')));
            $nuptk = trim((string) ($row[2] ?? '')) ?: null;
            $nik = trim((string) ($row[3] ?? '')) ?: null;
            $activeRaw = Str::upper(trim((string) ($row[4] ?? 'YA')));

            if ($name === '' && $email === '' && $nuptk === null && $nik === null) {
                continue;
            }

            if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages([
                    'excel_file' => "Baris {$rowNumber}: Nama Lengkap dan Alamat Email yang valid wajib diisi.",
                ]);
            }

            $item = [
                'name' => $name,
                'email' => $email,
                'nuptk' => $nuptk,
                'nik' => $nik,
                'is_active' => ! in_array($activeRaw, ['TIDAK', 'NONAKTIF', '0', 'NO', 'FALSE'], true),
            ];

            foreach (self::STRING_LIMITS as $field => $meta) {
                $val = $item[$field];
                if (is_string($val) && mb_strlen($val) > $meta['max']) {
                    throw ValidationException::withMessages([
                        'excel_file' => "Baris {$rowNumber}: Kolom {$meta['label']} terlalu panjang (maksimal {$meta['max']} karakter).",
                    ]);
                }
            }

            $parsedRows[] = $item;
        }

        if ($parsedRows === []) {
            throw ValidationException::withMessages([
                'excel_file' => 'Tidak ada baris data pengguna yang diisi di dalam file Excel.',
            ]);
        }

        $stats = DB::transaction(function () use ($parsedRows): array {
            $created = 0;
            $updated = 0;
            $defaultPassword = User::resolvedDefaultPassword();
            $defaultHash = Hash::make($defaultPassword);

            foreach ($parsedRows as $item) {
                $byEmail = User::query()->where('email', $item['email'])->first();
                $byNuptk = $item['nuptk'] !== null ? User::query()->where('nuptk', $item['nuptk'])->first() : null;
                $byNik = $item['nik'] !== null ? User::query()->where('nik', $item['nik'])->first() : null;

                if ($byEmail !== null && $byNuptk !== null && $byEmail->id !== $byNuptk->id) {
                    throw ValidationException::withMessages([
                        'excel_file' => "Email '{$item['email']}' dan NUPTK '{$item['nuptk']}' tercatat pada dua akun berbeda.",
                    ]);
                }

                $existing = $byEmail ?? $byNuptk;

                if ($byNik !== null && ($existing === null || $byNik->id !== $existing->id)) {
                    throw ValidationException::withMessages([
                        'excel_file' => "NIK '{$item['nik']}' sudah terdaftar pada akun lain ({$byNik->name}).",
                    ]);
                }

                if ($existing === null) {
                    User::query()->create([
                        'name' => $item['name'],
                        'email' => $item['email'],
                        'nuptk' => $item['nuptk'],
                        'nik' => $item['nik'],
                        'password' => $defaultHash,
                        'encrypted_password' => $defaultPassword,
                        'is_active' => $item['is_active'],
                    ]);
                    $created++;
                } elseif ($existing->isLockedSuperAdmin()) {
                    $existing->update([
                        'name' => $item['name'],
                    ]);
                    $updated++;
                } else {
                    $existing->update([
                        'name' => $item['name'],
                        'nuptk' => $item['nuptk'],
                        'nik' => $item['nik'],
                        'is_active' => $item['is_active'],
                    ]);
                    $updated++;
                }
            }

            return ['created' => $created, 'updated' => $updated];
        });

        $this->activity->execute(
            $actor,
            $actor?->name ?? 'Administrator',
            'Proktor',
            "Mengimpor akun guru/staf via Excel ({$stats['created']} baru, {$stats['updated']} diperbarui)",
        );

        return $stats;
    }

    /**
     * @param  list<string>  $headerRow
     */
    private function assertTemplateHeaderOrder(array $headerRow): void
    {
        foreach (self::EXPECTED_HEADER_PREFIXES as $index => $prefixes) {
            $rawCell = trim((string) ($headerRow[$index] ?? ''));
            if ($rawCell === '') {
                continue;
            }

            $normalized = Str::lower(trim(str_replace('*', '', $rawCell)));
            $matched = false;
            foreach ($prefixes as $prefix) {
                if ($normalized === $prefix || str_starts_with($normalized, $prefix.' ')) {
                    $matched = true;
                    break;
                }
            }

            if (! $matched) {
                throw ValidationException::withMessages([
                    'excel_file' => 'Urutan kolom Excel Data Guru tidak sesuai template resmi pada kolom ke-'.($index + 1)." (ditemukan '{$rawCell}'). Jangan menggeser atau mengubah urutan kolom template.",
                ]);
            }
        }
    }
}
