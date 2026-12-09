import path from 'node:path';
import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    downloadAndVerify,
    loadQaData,
    loginUi,
    logoutUi,
    qaArtifactsDir,
    writeTestCsv,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-GRADE-002: Input/Import PTS=80 & PAS=90, verifikasi matematika HPA=88 dan Kirim Nilai', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const g = data.grading;
    const entryRoom = `${sd.grades[0]} A`;
    const sample1 = sd.bulkStudents[0];
    const sample2 = sd.bulkStudents[1];

    await test.step('Siapkan bobot 40/20/40 dan Sumatif TP 1 = 90 sebagai Guru Mapel Utama', async () => {
        await ensureSdWorkspaceReady(page, data);
        await logoutUi(page);
        await loginUi(page, sd.teachers.utama.email, sd.teachers.utama.pass);

        await page.goto(`/penilaian/bobot?mapel=${sd.manualSubject.code}&kelas=${encodeURIComponent(entryRoom)}`, { waitUntil: 'networkidle' });
        await page.locator('input[name="weekly_hours"]').fill(g.weeklyHours);
        await page.locator('input[name="weight_nh"]').fill(g.weightNh);
        await page.locator('input[name="weight_pts"]').fill(g.weightPts);
        await page.locator('input[name="weight_pas"]').fill(g.weightPas);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Simpan")').click(),
        ]);

        await page.goto(`/penilaian/sumatif?mapel=${sd.manualSubject.code}&kelas=${encodeURIComponent(entryRoom)}`, { waitUntil: 'networkidle' });
        await page.locator('button[data-sumatif-open-create]').click();
        const mSum = page.locator('#modal-tambah-nh');
        await mSum.waitFor({ state: 'visible' });
        await mSum.locator('input[name="tp_number"]').fill('1');
        await mSum.locator('textarea[name="material_summary"]').fill(`Materi Inti ${entryRoom}`);
        await mSum.locator('input[data-sumatif-bulk]').fill(g.sumatifScorePrimary);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            mSum.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
    });

    await test.step('Unduh Template/Export dan Import PTS=80, PAS=90 di /penilaian/sas', async () => {
        await page.goto(`/penilaian/sas?mapel=${sd.manualSubject.code}&kelas=${encodeURIComponent(entryRoom)}`, { waitUntil: 'networkidle' });
        await downloadAndVerify(page, () => page.locator('a:has-text("Download Template / Export Excel")').click(), '.xlsx');
        await page.getByRole('button', { name: 'Import Excel', exact: true }).click();
        const mImpSas = page.locator('#modal-import-sas');
        await mImpSas.waitFor({ state: 'visible' });
        const sasCsv = writeTestCsv(
            path.join(qaArtifactsDir, 'import-sas-1a.csv'),
            ['NIS', 'NISN', 'Nama Santri', 'L/P', 'PTS', 'PAS / SAS'],
            [
                [sample1[0], sample1[1], sample1[2], sample1[3], g.ptsPrimary, g.pasPrimary],
                [sample2[0], sample2[1], sample2[2], sample2[3], g.ptsPrimary, g.sumatifScoreSecondary],
            ],
        );
        await mImpSas.locator('input[name="excel_file"]').setInputFiles(sasCsv);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            mImpSas.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
        await assertToast(page, 'PTS/PAS');
    });

    await test.step('Verifikasi HPA = 88 di /penilaian dan klik Kirim Nilai', async () => {
        await page.goto(`/penilaian?mapel=${sd.manualSubject.code}&kelas=${encodeURIComponent(entryRoom)}`, { waitUntil: 'networkidle' });
        const rowGrade = page.locator('tr', { hasText: sample1[2] }).first();
        const hpaCell = (await rowGrade.locator('td').nth(6).innerText()).trim();
        expect(hpaCell).toBe(g.expectedHpaPrimary);

        await page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
        const mKirim = page.locator('#modal-kirim-nilai');
        await mKirim.waitFor({ state: 'visible' });
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            mKirim.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
        await assertToast(page, 'Terkirim');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-GRADE-002');
    });
});
