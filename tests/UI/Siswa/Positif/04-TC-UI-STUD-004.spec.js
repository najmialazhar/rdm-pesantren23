import { test } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    loadQaData,
    selectExactOption,
    selectOptionContaining,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-STUD-004: Catat mutasi keluar siswa melalui /santri/alumni-mutasi', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;

    await test.step('Siapkan workspace SD dan tambah siswa calon mutasi di II A', async () => {
        await ensureSdWorkspaceReady(page, data);
        await page.goto('/santri', { waitUntil: 'networkidle' });
        const modalAdd = page.locator('#modal-tambah-santri');
        await page.locator('button:has-text("Tambah Santri")').click();
        await modalAdd.waitFor({ state: 'visible' });
        await modalAdd.locator('input[name="nis"]').fill(sd.mutationStudent.nis);
        await modalAdd.locator('input[name="nisn"]').fill(sd.mutationStudent.nisn);
        await selectExactOption(modalAdd.locator('select[name="classroom_id"]'), sd.mutationStudent.room);
        await modalAdd.locator('input[name="name"]').fill(sd.mutationStudent.name);
        await modalAdd.locator('select[name="gender"]').selectOption(sd.mutationStudent.gender);
        await modalAdd.locator('select[name="accepted_grade"]').selectOption(sd.grades[1]);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalAdd.locator('button[type="submit"]:has-text("Simpan")').click(),
        ]);
    });

    await test.step('Buka /santri/alumni-mutasi dan catat mutasi keluar siswa', async () => {
        await page.goto('/santri/alumni-mutasi', { waitUntil: 'networkidle' });
        await page.getByRole('button', { name: 'Catat Mutasi Keluar', exact: true }).click();
        const modalMut = page.locator('#modal-mutasi-keluar');
        await modalMut.waitFor({ state: 'visible' });
        await selectOptionContaining(modalMut.locator('select[name="student_id"]'), sd.mutationStudent.name);
        await modalMut.locator('select[name="category"]').selectOption('transferred');
        await modalMut.locator('input[name="mutation_date"]').fill('2026-10-01');
        await modalMut.locator('input[name="destination_school"]').fill('Lembaga Tujuan Lain');
        await modalMut.locator('textarea[name="reason"]').fill('Pindah domisili');
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalMut.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
        await assertToast(page, sd.mutationStudent.name);
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-STUD-004');
    });
});
