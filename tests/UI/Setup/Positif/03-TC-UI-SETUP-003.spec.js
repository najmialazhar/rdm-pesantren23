import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    loadQaData,
} from '../../helpers/qaContext.mjs';
import { setupSchoolViaUi } from '../../helpers/qaFlows.mjs';

test.use({ storageState: { cookies: [], origins: [] } });

test('TC-UI-SETUP-003: Aktivasi /setup jenjang SD (I–VI) dan verifikasi label otomatis', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;

    await test.step('Jalankan /setup jenjang SD / MI (Kelas I–VI)', async () => {
        await setupSchoolViaUi(page, sd);
    });

    await test.step('Verifikasi label default SD di /lembaga/profil', async () => {
        await page.goto('/lembaga/profil', { waitUntil: 'networkidle' });
        await expect(page.locator('input[name="institution_label"]')).toHaveValue(sd.expectedInstitutionLabel);
        await expect(page.locator('input[name="student_label"]')).toHaveValue(sd.expectedStudentLabel);
        await expect(page.locator('input[name="headmaster_title"]')).toHaveValue(sd.expectedHeadmasterLabel);
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-SETUP-003');
    });

    await test.step('Verifikasi sidebar & header aktif menampilkan nama lembaga SD', async () => {
        await page.goto('/beranda', { waitUntil: 'networkidle' });
        await assertToast(page, sd.schoolName);
    });
});
