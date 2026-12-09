import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertValidationError,
    attachScreenshot,
    loadQaData,
    restoreDbSnapshot,
} from '../../helpers/qaContext.mjs';

test.use({ storageState: { cookies: [], origins: [] } });

test('TC-UI-USER-001: Validasi negatif login (/masuk) menolak kata sandi salah', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;

    await test.step('Pulihkan kondisi baseline lembaga aktif tanpa sesi login', async () => {
        restoreDbSnapshot('sd-base');
        await page.context().clearCookies();
    });

    await test.step('Masukkan email valid dan kata sandi salah di /masuk', async () => {
        await page.goto('/masuk', { waitUntil: 'networkidle' });
        await page.locator('input[name="login"]').fill(sd.proktor.email);
        await page.locator('input[name="password"]').fill('KataSandiSalah#999');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Masuk")').click(),
        ]);
    });

    await test.step('Verifikasi tetap berada di /masuk dan pesan error login tampil', async () => {
        await expect(page).toHaveURL(/\/masuk/);
        await assertValidationError(page);
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-USER-001');
    });
});
