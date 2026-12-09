import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    loadQaData,
    loginUi,
    logoutUi,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-USER-004: Tetapkan peran rangkap Proktor di /administrasi/peran dan cek Mode Switcher', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const guruProktor = sd.teachers.proktorGuru;

    await test.step('Siapkan workspace SD (guru memiliki tugas Wali Kelas) dan buka /administrasi/peran', async () => {
        await ensureSdWorkspaceReady(page, data);
        await page.goto('/administrasi/peran', { waitUntil: 'networkidle' });
    });

    await test.step('Centang peran Proktor pada guru rangkap di /administrasi/peran dan simpan', async () => {
        const headers = await page.locator('table').first().locator('thead th').allInnerTexts();
        const proktorCol = headers.findIndex((h) => h.includes('Proktor'));
        const row = page.locator('tr', { hasText: guruProktor.name }).first();
        await row.locator('td').nth(proktorCol).locator('input[type="checkbox"]').check();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Simpan Pengaturan Admin & Peran")').click(),
        ]);
        await assertToast(page, 'berhasil');
    });

    await test.step('Login sebagai Guru+Proktor dan verifikasi Mode Switcher ke Mode Admin', async () => {
        await logoutUi(page);
        await loginUi(page, guruProktor.email, guruProktor.pass);
        await expect(page).toHaveURL(/\/beranda/);
        const modeAdminBtn = page.locator('header button:has-text("Mode Admin")');
        await expect(modeAdminBtn).toBeVisible();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modeAdminBtn.click(),
        ]);
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-USER-004');
    });
});
