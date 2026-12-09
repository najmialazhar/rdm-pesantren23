import { test } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertValidationError,
    attachScreenshot,
    loadQaData,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-SETUP-005: Proteksi ubah jenjang lintas tingkat ditolak saat rombel dan mapel sudah ada', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;

    await test.step('Siapkan lembaga SD yang sudah memiliki rombel & mapel', async () => {
        await ensureSdWorkspaceReady(page, data);
    });

    await test.step('Coba ubah Jenjang Lembaga dari SD ke MTs di /lembaga/profil', async () => {
        await page.goto('/lembaga/profil', { waitUntil: 'networkidle' });
        await page.locator('select[name="school_type"]').selectOption(sd.incompatibleSlug);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Simpan Profil")').click(),
        ]);
    });

    await test.step('Verifikasi sistem menolak perubahan jenjang lintas tingkat', async () => {
        await assertValidationError(page, 'tidak dapat diubah');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-SETUP-005');
    });
});
