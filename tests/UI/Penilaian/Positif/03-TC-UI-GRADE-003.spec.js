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

test('TC-UI-GRADE-003: Buka Kunci via /rapor/status-nilai (Mode Admin Guru+Proktor) & Kirim Ulang oleh Guru Mapel', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const entryRoom = `${sd.grades[0]} A`;

    await test.step('Siapkan workspace SD yang sudah dinilai dan terkirim', async () => {
        await ensureSdWorkspaceReady(page, data, { withGrades: true });
    });

    await test.step('Login Guru+Proktor, pindah ke Mode Admin, lalu Buka Kunci nilai kelas I A', async () => {
        await logoutUi(page);
        await loginUi(page, sd.teachers.proktorGuru.email, sd.teachers.proktorGuru.pass);

        const adminBtn = page.locator('header button:has-text("Mode Admin")');
        if ((await adminBtn.count()) > 0) {
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                adminBtn.click(),
            ]);
        }

        await page.goto('/rapor/status-nilai', { waitUntil: 'networkidle' });
        const selectKelas = page.locator('select[name="kelas"]');
        const entryRoomOpt = await selectKelas.locator('option', { hasText: entryRoom }).first().getAttribute('value');
        if (entryRoomOpt && (await selectKelas.inputValue()) !== entryRoomOpt) {
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                selectKelas.selectOption(entryRoomOpt),
            ]);
        }

        const statusRow = page.locator('tr', { hasText: sd.manualSubject.name }).first();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            statusRow.locator('button:has-text("Buka Kunci")').click(),
        ]);
        await assertToast(page, 'dibuka');
    });

    await test.step('Login kembali Guru Utama dan Kirim Nilai ulang sampai status Terkirim', async () => {
        await logoutUi(page);
        await loginUi(page, sd.teachers.utama.email, sd.teachers.utama.pass);
        await page.goto(`/penilaian?mapel=${sd.manualSubject.code}&kelas=${encodeURIComponent(entryRoom)}`, { waitUntil: 'networkidle' });
        await page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
        const mKirim = page.locator('#modal-kirim-nilai');
        await mKirim.waitFor({ state: 'visible' });
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            mKirim.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
        await assertToast(page, 'Terkirim');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-GRADE-003');
    });
});
