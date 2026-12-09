import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    attachScreenshot,
    loadQaData,
} from '../../helpers/qaContext.mjs';
import { setupSchoolViaUi } from '../../helpers/qaFlows.mjs';

test.use({ storageState: { cookies: [], origins: [] } });

test('TC-UI-SETUP-004: Aktivasi /setup jenjang MTs (VII–IX) dan SMA (X–XII) dengan label dinamis', async ({ page }, testInfo) => {
    const data = loadQaData();

    for (const slug of ['mts', 'sma']) {
        const scenario = data.scenarios[slug];

        await test.step(`[${slug.toUpperCase()}] Aktivasi /setup jenjang ${scenario.schoolName}`, async () => {
            await setupSchoolViaUi(page, scenario);
        });

        await test.step(`[${slug.toUpperCase()}] Verifikasi label lembaga, peserta didik & pimpinan`, async () => {
            await page.goto('/lembaga/profil', { waitUntil: 'networkidle' });
            await expect(page.locator('input[name="institution_label"]')).toHaveValue(scenario.expectedInstitutionLabel);
            await expect(page.locator('input[name="student_label"]')).toHaveValue(scenario.expectedStudentLabel);
            await expect(page.locator('input[name="headmaster_title"]')).toHaveValue(scenario.expectedHeadmasterLabel);
            await assertNoBrokenUi(page);
            await attachScreenshot(page, testInfo, `TC-UI-SETUP-004-${slug}`);
        });
    }
});
