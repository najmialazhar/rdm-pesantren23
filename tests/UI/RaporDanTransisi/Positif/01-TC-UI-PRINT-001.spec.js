import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    downloadAndVerify,
    loadQaData,
    loginUi,
    logoutUi,
    openDropdownAndClick,
    openPrintTabAndVerify,
    selectExactOption,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-PRINT-001: Pengaturan cetak watermark, filter tingkat asli & cetak seluruh PDF + Legger Excel I–VI', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const entryGrade = sd.grades[0];
    const gradGrade = sd.grades[sd.grades.length - 1];
    const sampleEntry = sd.bulkStudents[0];
    const sampleGrad = sd.bulkStudents.find((r) => r[4] === `${gradGrade} A`) || sd.bulkStudents[sd.bulkStudents.length - 1];

    await test.step('Siapkan workspace SD yang sudah dinilai dan login sebagai Proktor Utama', async () => {
        await ensureSdWorkspaceReady(page, data, { withGrades: true });
        await logoutUi(page);
        await loginUi(page, sd.proktor.email, sd.proktor.pass);
    });

    await test.step('Simpan Pengaturan Cetak dengan Watermark aktif di /rapor/pengaturan-cetak', async () => {
        await page.goto('/rapor/pengaturan-cetak', { waitUntil: 'networkidle' });
        await page.locator('input[name="report_place"]').fill('Bandung');
        await page.locator('input[name="report_date"]').fill('2026-06-20');
        await page.locator('input[name="watermark_text"]').fill('ASLI SD');
        await page.locator('input[name="show_watermark"]').check();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('main button[type="submit"]:has-text("Simpan Pengaturan Cetak")').click(),
        ]);
        await assertToast(page, 'berhasil');
    });

    await test.step('Verifikasi urutan dropdown Tingkat di /rapor & cetak PDF/Legger Excel di semua tingkat I–VI', async () => {
        await page.goto('/rapor', { waitUntil: 'networkidle' });
        const tingkatOpts = (await page.locator('select[name="tingkat"] option').allInnerTexts()).map((t) => t.trim());
        expect(tingkatOpts).toEqual(sd.grades);

        for (const grade of sd.grades) {
            if ((await page.locator('select[name="tingkat"]').inputValue()) !== grade) {
                await Promise.all([
                    page.waitForNavigation({ waitUntil: 'networkidle' }),
                    page.locator('select[name="tingkat"]').selectOption(grade),
                ]);
            }
            const roomName = `${grade} A`;
            await selectExactOption(page.locator('select[name="kelas"]'), roomName);
            await page.waitForLoadState('networkidle');

            if (grade === entryGrade || grade === gradGrade) {
                const targetSt = grade === entryGrade ? sampleEntry : sampleGrad;
                const rowSt = page.locator('tr', { hasText: targetSt[2] }).first();
                await openPrintTabAndVerify(page, () => rowSt.locator('a:has-text("Rapor")').click(), [
                    targetSt[2],
                    sd.manualSubject.name,
                    data.grading.expectedHpaPrimary,
                    sd.ekskulName,
                    data.grading.ekskulPredicate,
                    'ASLI SD',
                ]);
                await openPrintTabAndVerify(page, () => rowSt.locator('a:has-text("Nilai")').click(), [targetSt[2], data.grading.expectedHpaPrimary]);
                await openPrintTabAndVerify(page, () => rowSt.locator('a:has-text("Rekap")').click(), [targetSt[2]]);
                const ddId = await rowSt.locator('button[popovertarget]').getAttribute('popovertarget');
                await openPrintTabAndVerify(page, () => openDropdownAndClick(page, ddId, 'Sampul'), [targetSt[2]]);
                await openPrintTabAndVerify(page, () => openDropdownAndClick(page, ddId, 'Identitas'), [targetSt[2]]);
                await openPrintTabAndVerify(page, () => openDropdownAndClick(page, ddId, 'Lampiran'), [targetSt[2]]);
                await openPrintTabAndVerify(page, () => page.getByRole('link', { name: 'Semua Rapor', exact: true }).click(), [targetSt[2]]);
                await openPrintTabAndVerify(page, () => page.getByRole('link', { name: 'Legger PDF', exact: true }).click(), [targetSt[2]]);
            } else {
                await openPrintTabAndVerify(page, () => page.getByRole('link', { name: 'Legger PDF', exact: true }).click(), [roomName]);
            }

            await downloadAndVerify(page, () => page.getByRole('link', { name: 'Legger Excel', exact: true }).click(), '.xlsx');
        }

        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-PRINT-001');
    });
});
