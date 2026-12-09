import { test } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertValidationError,
    attachScreenshot,
    expectForbidden,
    loadQaData,
    loginUi,
    logoutUi,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-EKSKUL-001: Pembatasan akses 403 Pembina Ekskul murni dan tolak nilai ekskul > 100', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const sampleEntry = sd.bulkStudents[0];

    await test.step('Siapkan workspace SD dan login sebagai Pembina Ekskul murni (NUPTK)', async () => {
        await ensureSdWorkspaceReady(page, data);
        await logoutUi(page);
        await loginUi(page, sd.teachers.ekskulOnly.nuptk, sd.teachers.ekskulOnly.pass);
    });

    await test.step('Verifikasi halaman admin (/pengguna) dan /rapor memblokir Pembina Ekskul dengan 403 Forbidden', async () => {
        await expectForbidden(page, '/pengguna');
        await expectForbidden(page, '/rapor');
    });

    await test.step('Daftarkan siswa dan uji validasi negatif nilai ekskul = 125 ditolak', async () => {
        await page.goto('/tugas-tambahan/ekstrakurikuler', { waitUntil: 'networkidle' });
        await page.locator('button:has-text("Tambah Peserta")').click();
        const modalPeserta = page.locator('#modal-tambah-peserta-ekskul');
        await modalPeserta.waitFor({ state: 'visible' });
        await modalPeserta.locator('tr', { hasText: sampleEntry[2] }).locator('input[type="checkbox"]').check();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalPeserta.locator('button[type="submit"]:has-text("Daftarkan")').click(),
        ]);

        await page.locator('tr', { hasText: sampleEntry[2] }).locator('input[name$="[score]"]').fill(data.grading.ekskulInvalidScore);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Simpan Nilai Ekskul")').click(),
        ]);
        await assertValidationError(page);
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-EKSKUL-001');
    });
});
