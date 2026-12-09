import { test } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    loadQaData,
    loginUi,
    logoutUi,
    selectOptionContaining,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-WALAS-001: Wali Kelas input Absensi S/I/A, Prestasi siswa & Catatan Wali Kelas', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const sampleEntry = sd.bulkStudents[0];

    await test.step('Siapkan workspace SD dan login sebagai Wali Kelas I A (Guru Utama)', async () => {
        await ensureSdWorkspaceReady(page, data);
        await logoutUi(page);
        await loginUi(page, sd.teachers.utama.email, sd.teachers.utama.pass);
    });

    await test.step('Simpan Absensi S=1, I=1, A=0 di /wali-kelas/absensi-kepribadian', async () => {
        await page.goto('/wali-kelas/absensi-kepribadian', { waitUntil: 'networkidle' });
        const absRow = page.locator('tr', { hasText: sampleEntry[2] }).first();
        await absRow.locator('input[name$="[sick]"]').fill('1');
        await absRow.locator('input[name$="[permission]"]').fill('1');
        await absRow.locator('input[name$="[absent]"]').fill('0');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Simpan Absensi")').click(),
        ]);
        await assertToast(page, 'disimpan');
    });

    await test.step('Tambah Prestasi siswa di /wali-kelas/prestasi', async () => {
        await page.goto('/wali-kelas/prestasi', { waitUntil: 'networkidle' });
        await page.locator('button:has-text("Tambah Prestasi")').click();
        const mPrest = page.locator('#modal-tambah-prestasi');
        await mPrest.waitFor({ state: 'visible' });
        await selectOptionContaining(mPrest.locator('select[name="student_id"]'), sampleEntry[2]);
        await mPrest.locator('select[name="type"]').selectOption('Akademik');
        await mPrest.locator('textarea[name="title"]').fill(`Juara 1 Olimpiade ${sd.schoolName}`);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            mPrest.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
        await assertToast(page, sampleEntry[2]);
    });

    await test.step('Simpan Catatan Wali Kelas di /wali-kelas/catatan', async () => {
        await page.goto('/wali-kelas/catatan', { waitUntil: 'networkidle' });
        await page.locator('tr', { hasText: sampleEntry[2] }).locator('textarea[name^="notes["]').fill('Terus pertahankan prestasi belajar.');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"][form="form-catatan-walas"]').click(),
        ]);
        await assertToast(page, 'disimpan');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-WALAS-001');
    });
});
