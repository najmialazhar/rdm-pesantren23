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

test('TC-UI-USER-003: Export Excel, Download Template dan Bulk Import guru via CSV', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;

    await test.step('Pulihkan baseline SD dan buka /pengguna', async () => {
        restoreDbSnapshot('sd-base');
        await ensureAdminSession(page, sd.proktor);
        await page.goto('/pengguna', { waitUntil: 'networkidle' });
    });

    await test.step('Unduh Export Excel dan Template Excel (.xlsx)', async () => {
        await downloadAndVerify(page, () => page.locator('a:has-text("Export Excel")').click(), '.xlsx');
        await page.getByRole('button', { name: 'Import Excel', exact: true }).click();
        const modalImp = page.locator('#modal-import-pengguna');
        await modalImp.waitFor({ state: 'visible' });
        await downloadAndVerify(page, () => modalImp.locator('a:has-text("Download Template Excel")').click(), '.xlsx');
    });

    await test.step('Unggah file CSV berisi 3 guru dan jalankan Mulai Import Excel', async () => {
        const modalImp = page.locator('#modal-import-pengguna');
        const usersCsv = writeTestCsv(
            path.join(qaArtifactsDir, 'import-users-sd.csv'),
            ['Nama Lengkap', 'Alamat Email', 'NUPTK', 'NIK', 'Aktif'],
            sd.bulkTeachers,
        );
        await modalImp.locator('input[name="excel_file"]').setInputFiles(usersCsv);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalImp.locator('button[type="submit"]:has-text("Mulai Import Excel")').click(),
        ]);
        await assertToast(page, 'Impor Excel selesai');
    });

    await test.step('Pastikan seluruh guru hasil import tampil di tabel /pengguna', async () => {
        for (const teacher of sd.bulkTeachers) {
            await page.locator('tr', { hasText: teacher[0] }).first().waitFor({ state: 'visible' });
        }
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-USER-003');
    });
});
