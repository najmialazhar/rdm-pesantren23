import fs from 'node:fs';
import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    confirmDialogAccept,
    downloadAndVerify,
    loadQaData,
    loginUi,
    logoutUi,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-BACKUP-001: Buat, unduh, validasi schema JSON .rdm dan pulihkan data di /administrasi/backup-restore', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;

    await test.step('Siapkan workspace SD yang sudah dinilai dan login sebagai Proktor Utama', async () => {
        await ensureSdWorkspaceReady(page, data, { withGrades: true });
        await logoutUi(page);
        await loginUi(page, sd.proktor.email, sd.proktor.pass);
    });

    let downloadedBackup;
    await test.step('Buat cadangan baru dan unduh file .rdm dari /administrasi/backup-restore', async () => {
        await page.goto('/administrasi/backup-restore', { waitUntil: 'networkidle' });
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Buat Backup Sekarang")').click(),
        ]);
        await assertToast(page, 'Cadangan');

        downloadedBackup = await downloadAndVerify(
            page,
            () => page.locator('a:has-text("Unduh")').first().click(),
            '.rdm',
        );
    });

    await test.step('Validasi isi payload JSON (.rdm) lalu unggah kembali untuk Restore', async () => {
        const rawJson = JSON.parse(fs.readFileSync(downloadedBackup.path, 'utf8'));
        expect(rawJson.app_version).toBeTruthy();
        expect(Array.isArray(rawJson.tables?.students)).toBe(true);
        expect(Array.isArray(rawJson.tables?.final_grades)).toBe(true);
        expect(Array.isArray(rawJson.tables?.student_extracurriculars)).toBe(true);

        await page.locator('input[name="backup_file"]').setInputFiles(downloadedBackup.path);
        await confirmDialogAccept(page, () => page.locator('button[type="submit"]:has-text("Pulihkan Data")').click());
        await assertToast(page, 'dipulihkan');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-BACKUP-001');
    });
});
