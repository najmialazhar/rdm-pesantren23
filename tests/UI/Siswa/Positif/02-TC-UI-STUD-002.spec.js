import path from 'node:path';
import { test } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    downloadAndVerify,
    loadQaData,
    qaArtifactsDir,
    writeTestCsv,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-STUD-002: Export Excel, Download Template & Bulk Import siswa ke seluruh tingkat (I–VI)', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;

    await test.step('Siapkan workspace SD dan buka /santri', async () => {
        await ensureSdWorkspaceReady(page, data);
        await page.goto('/santri', { waitUntil: 'networkidle' });
    });

    await test.step('Unduh Export Excel & Template Excel siswa (.xlsx)', async () => {
        await downloadAndVerify(page, () => page.locator('a:has-text("Export Excel")').click(), '.xlsx');
        await page.getByRole('button', { name: 'Import Excel', exact: true }).click();
        const modalImp = page.locator('#modal-import-santri');
        await modalImp.waitFor({ state: 'visible' });
        await downloadAndVerify(page, () => modalImp.locator('a:has-text("Download Template Excel")').click(), '.xlsx');
    });

    await test.step('Unggah CSV siswa lintas seluruh tingkat kelas (I A–VI A) & verifikasi masuk tabel', async () => {
        const modalImp = page.locator('#modal-import-santri');
        const batchRows = sd.bulkStudents.map((row, idx) => [
            `9910${idx + 1}`,
            `009910010${idx + 1}`,
            `${row[2]} Batch`,
            row[3],
            row[4],
            row[5],
            row[6],
            row[7],
            row[8],
            row[9],
            row[10],
            row[11],
            row[12],
            row[13],
            row[14],
        ]);
        const stCsv = writeTestCsv(
            path.join(qaArtifactsDir, 'import-students-batch-sd.csv'),
            [
                'NIS', 'NISN', 'Nama Lengkap Santri', 'L/P', 'Rombel', 'Tempat Lahir',
                'Tanggal Lahir', 'Agama', 'Status Keluarga', 'Anak Ke', 'Telpon Santri', 'Alamat Santri',
                'Sekolah Asal', 'Tanggal Diterima', 'Terima di Kelas',
            ],
            batchRows,
        );
        await modalImp.locator('input[name="excel_file"]').setInputFiles(stCsv);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalImp.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
        await assertToast(page, batchRows[0][2]);

        for (const row of batchRows) {
            await page.locator('tr', { hasText: row[2] }).first().waitFor({ state: 'visible' });
        }
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-STUD-002');
    });
});
