import path from 'node:path';
import { test } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    downloadAndVerify,
    ensureAdminSession,
    loadQaData,
    qaArtifactsDir,
    restoreDbSnapshot,
    writeTestCsv,
} from '../../helpers/qaContext.mjs';

test('TC-UI-ACAD-003: Export, Download Template & Bulk Import mapel token SEMUA dan rentang tingkat', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;

    await test.step('Pulihkan baseline SD dan siapkan kelompok mapel', async () => {
        restoreDbSnapshot('sd-base');
        await ensureAdminSession(page, sd.proktor);
        await page.goto('/lembaga/mapel?tab=kelompok', { waitUntil: 'networkidle' });
        const modalGrp = page.locator('#modal-tambah-kelompok');
        for (const [idx, grpName] of data.subjectGroups.entries()) {
            await page.locator('button:has-text("Tambah Kelompok")').click();
            await modalGrp.waitFor({ state: 'visible' });
            await modalGrp.locator('input[name="name"]').fill(grpName);
            await modalGrp.locator('input[name="sort_order"]').fill(String(idx + 1));
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalGrp.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
        }
    });

    await test.step('Unduh Export Excel & Template Excel mapel di /lembaga/mapel', async () => {
        await page.goto('/lembaga/mapel', { waitUntil: 'networkidle' });
        await downloadAndVerify(page, () => page.locator('a:has-text("Export Excel")').click(), '.xlsx');
        await page.getByRole('button', { name: 'Import Excel', exact: true }).click();
        const modalImp = page.locator('#modal-import-mapel');
        await modalImp.waitFor({ state: 'visible' });
        await downloadAndVerify(page, () => modalImp.locator('a:has-text("Download Template Excel")').click(), '.xlsx');
    });

    await test.step('Unggah CSV mapel token SEMUA dan daftar tingkat koma lalu verifikasi tampil di tabel', async () => {
        const modalImp = page.locator('#modal-import-mapel');
        const subCsv = writeTestCsv(
            path.join(qaArtifactsDir, 'import-subjects-sd.csv'),
            ['Kode Mapel', 'Nama Mata Pelajaran', 'Kelompok Mapel', 'Tingkat', 'KKM'],
            sd.importSubjects,
        );
        await modalImp.locator('input[name="excel_file"]').setInputFiles(subCsv);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalImp.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
        await assertToast(page, sd.importSubjects[0][1]);

        for (const subRow of sd.importSubjects) {
            await page.locator('tr', { hasText: subRow[1] }).first().waitFor({ state: 'visible' });
        }
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-ACAD-003');
    });
});
