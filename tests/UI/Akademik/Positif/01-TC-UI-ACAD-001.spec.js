import { test } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    ensureAdminSession,
    loadQaData,
    restoreDbSnapshot,
} from '../../helpers/qaContext.mjs';

test('TC-UI-ACAD-001: Tambah Master Tahun Pelajaran 2025/2026 & 2026/2027 lalu pindah Semester Genap', async ({ page }, testInfo) => {
    const data = loadQaData();

    await test.step('Pulihkan baseline SD dan buka /akademik?tab=tahun-pelajaran', async () => {
        restoreDbSnapshot('sd-base');
        await ensureAdminSession(page, data.scenarios.sd.proktor);
        await page.goto('/akademik?tab=tahun-pelajaran', { waitUntil: 'networkidle' });
    });

    await test.step('Tambahkan Tahun Pelajaran 2025/2026, aktifkan, lalu tambahkan 2026/2027', async () => {
        const modalTa = page.locator('#modal-tambah-ta');
        await page.locator('button:has-text("Tambah Tahun Pelajaran")').click();
        await modalTa.waitFor({ state: 'visible' });
        await modalTa.locator('input[name="academic_year"]').fill(data.academic.activeYear);
        await modalTa.locator('select[name="semester"]').selectOption(data.academic.initialSemester);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalTa.locator('button[type="submit"]:has-text("Simpan ke Master")').click(),
        ]);
        await assertToast(page, data.academic.activeYear);

        const row2025 = page.locator('tr', { hasText: data.academic.activeYear }).first();
        if ((await row2025.locator('button[type="submit"]:has-text("Aktifkan")').count()) > 0) {
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                row2025.locator('button[type="submit"]:has-text("Aktifkan")').click(),
            ]);
        }

        await page.goto('/akademik?tab=tahun-pelajaran', { waitUntil: 'networkidle' });
        await page.locator('button:has-text("Tambah Tahun Pelajaran")').click();
        await modalTa.waitFor({ state: 'visible' });
        await modalTa.locator('input[name="academic_year"]').fill(data.academic.nextYear);
        await modalTa.locator('select[name="semester"]').selectOption(data.academic.initialSemester);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalTa.locator('button[type="submit"]:has-text("Simpan ke Master")').click(),
        ]);
        await assertToast(page, data.academic.nextYear);
    });

    await test.step('Pindah periode aktif ke 2025/2026 Semester Genap di /akademik', async () => {
        await page.goto('/akademik', { waitUntil: 'networkidle' });
        const formAktif = page.locator('form[action*="aktifkan-pilihan"]');
        await formAktif.locator('select[name="academic_year"]').selectOption(data.academic.activeYear);
        await formAktif.locator('select[name="semester"]').selectOption(data.academic.activeSemester);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            formAktif.locator('button[type="submit"]:has-text("Simpan Pengaturan")').click(),
        ]);
        await assertToast(page, 'Genap');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-ACAD-001');
    });
});
