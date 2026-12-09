import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    loadQaData,
    selectExactOption,
    selectOptionContaining,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-STUD-003: Pindah Kelas hanya menampilkan rombel paralel setingkat & memindahkan siswa', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const entryGrade = sd.grades[0];
    const gradRoom = `${sd.grades[sd.grades.length - 1]} A`;

    await test.step('Siapkan workspace SD dan tambah siswa target di rombel awal I A', async () => {
        await ensureSdWorkspaceReady(page, data);
        await page.goto('/santri', { waitUntil: 'networkidle' });
        const modalAdd = page.locator('#modal-tambah-santri');
        await page.locator('button:has-text("Tambah Santri")').click();
        await modalAdd.waitFor({ state: 'visible' });
        await modalAdd.locator('input[name="nis"]').fill(sd.transferStudent.nis);
        await modalAdd.locator('input[name="nisn"]').fill(sd.transferStudent.nisn);
        await selectExactOption(modalAdd.locator('select[name="classroom_id"]'), sd.transferStudent.fromRoom);
        await modalAdd.locator('input[name="name"]').fill(sd.transferStudent.name);
        await modalAdd.locator('select[name="gender"]').selectOption(sd.transferStudent.gender);
        await modalAdd.locator('select[name="accepted_grade"]').selectOption(entryGrade);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalAdd.locator('button[type="submit"]:has-text("Simpan")').click(),
        ]);
    });

    await test.step('Buka /santri/pindah-kelas dan verifikasi filter Rombel Tujuan hanya setingkat', async () => {
        await page.goto('/santri/pindah-kelas', { waitUntil: 'networkidle' });
        await selectOptionContaining(page.locator('select[name="student_id"]'), sd.transferStudent.name);

        const targetOpts = (await page.locator('select[name="to_classroom_id"] option').allInnerTexts())
            .map((t) => t.trim())
            .filter((t) => t !== 'Pilih rombel tujuan' && t !== '');

        expect(targetOpts.some((t) => t.includes(sd.transferStudent.toRoom))).toBe(true);
        expect(targetOpts.some((t) => t.includes(gradRoom))).toBe(false);
    });

    await test.step('Proses pindah kelas ke I B dan verifikasi riwayat perpindahan', async () => {
        await selectOptionContaining(page.locator('select[name="to_classroom_id"]'), sd.transferStudent.toRoom);
        await page.locator('input[name="reason"]').fill('Penyesuaian rombel paralel');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('main button[type="submit"]:has-text("Proses Pindah Kelas")').click(),
        ]);
        await assertToast(page, 'Penyesuaian rombel paralel');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-STUD-003');
    });
});
