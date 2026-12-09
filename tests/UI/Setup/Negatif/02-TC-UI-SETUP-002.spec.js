import path from 'node:path';
import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertValidationError,
    attachScreenshot,
    loadQaData,
    qaArtifactsDir,
    resetToBlankDb,
    writeInvalidTextFile,
} from '../../helpers/qaContext.mjs';

test.use({ storageState: { cookies: [], origins: [] } });

test('TC-UI-SETUP-002: Validasi negatif aktivasi /setup tolak sandi beda dan file non-gambar', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const invalidFile = writeInvalidTextFile(path.join(qaArtifactsDir, 'invalid-logo.txt'));

    await test.step('Reset DB kosong dan buka /setup', async () => {
        resetToBlankDb();
        await page.context().clearCookies();
        await page.goto('/setup', { waitUntil: 'networkidle' });
    });

    await test.step('Isi konfirmasi sandi berbeda dan unggah file .txt lalu submit', async () => {
        await page.locator('input[name="name"]').fill(sd.schoolName);
        await page.locator('input[name="admin_name"]').fill(sd.proktor.name);
        await page.locator('input[name="admin_email"]').fill(sd.proktor.email);
        await page.locator('input[name="admin_password"]').fill(sd.proktor.pass);
        await page.locator('input[name="admin_password_confirmation"]').fill('SandiTidakCocok#99');
        await page.locator('input[name="app_logo_file"]').setInputFiles(invalidFile);

        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]').click(),
        ]);
    });

    await test.step('Pastikan tetap berada di /setup dan pesan error validasi muncul', async () => {
        await expect(page).toHaveURL(/\/setup/);
        await assertValidationError(page);
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-SETUP-002');
    });
});
