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

test('TC-UI-EKSKUL-002: Pembina Ekskul daftarkan siswa lintas tingkat & simpan nilai ekskul permanen', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const g = data.grading;
    const sampleEntry = sd.bulkStudents[0];
    const sampleGrad = sd.bulkStudents.find((r) => r[4] === `${sd.grades[sd.grades.length - 1]} A`) || sd.bulkStudents[sd.bulkStudents.length - 1];

    await test.step('Siapkan workspace SD dan buka /tugas-tambahan/ekstrakurikuler lewat sidebar Pembina', async () => {
        await ensureSdWorkspaceReady(page, data);
        await logoutUi(page);
        await loginUi(page, sd.teachers.ekskulOnly.nuptk, sd.teachers.ekskulOnly.pass);

        await page.goto('/beranda', { waitUntil: 'networkidle' });
        const ekskulDetails = page.locator('aside details', { hasText: 'Ekstrakurikuler' });
        await ekskulDetails.waitFor({ state: 'visible' });
        if ((await ekskulDetails.getAttribute('open')) === null) {
            await ekskulDetails.locator('> summary').click();
        }
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            ekskulDetails.locator('a', { hasText: sd.ekskulName }).first().click(),
        ]);
        await expect(page).toHaveURL(/\/tugas-tambahan\/ekstrakurikuler/);
    });

    await test.step('Daftarkan siswa tingkat awal & siswa tingkat akhir ke ekskul', async () => {
        await page.locator('button:has-text("Tambah Peserta")').click();
        const modalPeserta = page.locator('#modal-tambah-peserta-ekskul');
        await modalPeserta.waitFor({ state: 'visible' });
        await modalPeserta.locator('tr', { hasText: sampleEntry[2] }).locator('input[type="checkbox"]').check();
        await modalPeserta.locator('tr', { hasText: sampleGrad[2] }).locator('input[type="checkbox"]').check();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalPeserta.locator('button[type="submit"]:has-text("Daftarkan")').click(),
        ]);
        await assertToast(page, 'berhasil');
    });

    await test.step('Isi nilai ekskul valid (94 & 90, Sangat Baik), simpan dan verifikasi setelah reload', async () => {
        const rowEntry = page.locator('tr', { hasText: sampleEntry[2] }).first();
        await rowEntry.locator('input[name$="[score]"]').fill(g.ekskulScoreEntry);
        await rowEntry.locator('select[name$="[predicate]"]').selectOption(g.ekskulPredicate);
        await rowEntry.locator('input[name$="[note]"]').fill('Aktif dan berprestasi di kegiatan ekskul');

        const rowGrad = page.locator('tr', { hasText: sampleGrad[2] }).first();
        await rowGrad.locator('input[name$="[score]"]').fill(g.ekskulScoreGrad);
        await rowGrad.locator('select[name$="[predicate]"]').selectOption(g.ekskulPredicate);
        await rowGrad.locator('input[name$="[note]"]').fill('Teladan bagi adik kelas');

        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Simpan Nilai Ekskul")').click(),
        ]);
        await assertToast(page, 'disimpan');

        await page.goto('/tugas-tambahan/ekstrakurikuler', { waitUntil: 'networkidle' });
        await expect(page.locator('tr', { hasText: sampleEntry[2] }).locator('input[name$="[score]"]')).toHaveValue(g.ekskulScoreEntry);
        await expect(page.locator('tr', { hasText: sampleGrad[2] }).locator('input[name$="[score]"]')).toHaveValue(g.ekskulScoreGrad);
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-EKSKUL-002');
    });
});
