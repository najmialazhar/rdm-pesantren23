import path from 'node:path';
import { test } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    downloadAndVerify,
    loadQaData,
    loginUi,
    logoutUi,
    openDropdownAndClick,
    qaArtifactsDir,
    writeTestCsv,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-GRADE-001: Guru Mapel atur bobot 40/20/40, tambah Sumatif TP 1 & Bulk Import Sumatif via CSV', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const g = data.grading;
    const entryRoom = `${sd.grades[0]} A`;
    const sample1 = sd.bulkStudents[0];
    const sample2 = sd.bulkStudents[1];

    await test.step('Siapkan workspace SD dan login sebagai Guru Mapel Utama', async () => {
        await ensureSdWorkspaceReady(page, data);
        await logoutUi(page);
        await loginUi(page, sd.teachers.utama.email, sd.teachers.utama.pass);
    });

    await test.step('Simpan bobot penilaian 40% / 20% / 40% di /penilaian/bobot', async () => {
        await page.goto(`/penilaian/bobot?mapel=${sd.manualSubject.code}&kelas=${encodeURIComponent(entryRoom)}`, { waitUntil: 'networkidle' });
        await page.locator('input[name="weekly_hours"]').fill(g.weeklyHours);
        await page.locator('input[name="weight_nh"]').fill(g.weightNh);
        await page.locator('input[name="weight_pts"]').fill(g.weightPts);
        await page.locator('input[name="weight_pas"]').fill(g.weightPas);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Simpan")').click(),
        ]);
        await assertToast(page, 'Bobot');
    });

    await test.step('Tambah Sumatif TP 1 lalu unduh Template/Export dan Import Nilai Sumatif via CSV', async () => {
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
        await assertToast(page, 'TP 1');

        await downloadAndVerify(page, () => openDropdownAndClick(page, 'aksi-excel-sumatif', 'Download Template / Export'), '.xlsx');
        await openDropdownAndClick(page, 'aksi-excel-sumatif', 'Import Nilai Excel');
        const mImp = page.locator('#modal-import-sumatif');
        await mImp.waitFor({ state: 'visible' });
        const sumCsv = writeTestCsv(
            path.join(qaArtifactsDir, 'import-sumatif-1a.csv'),
            ['NIS', 'NISN', 'Nama Santri', 'L/P', 'TP 1'],
            [
                [sample1[0], sample1[1], sample1[2], sample1[3], g.sumatifScorePrimary],
                [sample2[0], sample2[1], sample2[2], sample2[3], g.sumatifScoreSecondary],
            ],
        );
        await mImp.locator('input[name="excel_file"]').setInputFiles(sumCsv);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            mImp.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
        await assertToast(page, 'sumatif');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-GRADE-001');
    });
});
