import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    attachScreenshot,
    loadQaData,
    resetToBlankDb,
} from '../../helpers/qaContext.mjs';

test.use({ storageState: { cookies: [], origins: [] } });

test('TC-UI-SETUP-001: Redirect DB kosong ke /setup dan tampilkan tepat 3 opsi jenjang', async ({ page }, testInfo) => {
    loadQaData();

    await test.step('Reset database ke kondisi 0 (kosong)', async () => {
        resetToBlankDb();
        await page.context().clearCookies();
    });

    await test.step('Akses URL root / dan verifikasi redirect ke /setup', async () => {
        await page.goto('/', { waitUntil: 'networkidle' });
        await expect(page).toHaveURL(/\/setup/);
    });

    await test.step('Verifikasi dropdown Jenjang Lembaga menampilkan tepat 3 opsi', async () => {
        const options = await page.locator('select[name="school_type"] option').allInnerTexts();
        const cleaned = options.map((t) => t.trim());
        expect(cleaned).toHaveLength(3);
        expect(cleaned[0]).toContain('SD / MI');
        expect(cleaned[1]).toContain('SMP / MTs');
        expect(cleaned[2]).toContain('SMA / MA / SMK');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-SETUP-001');
    });
});
