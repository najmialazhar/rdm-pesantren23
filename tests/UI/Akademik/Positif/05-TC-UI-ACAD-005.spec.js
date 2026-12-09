import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    loadQaData,
    selectOptionContaining,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-ACAD-005: Penugasan Guru Pengampu di seluruh tingkat kelas (I A–VI A) via /guru/mengajar', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;

    await test.step('Siapkan workspace SD lengkap', async () => {
        await ensureSdWorkspaceReady(page, data);
    });

    await test.step('Tetapkan Guru Utama mengampu mapel utama di setiap tingkat I A..VI A', async () => {
        await page.goto('/guru/mengajar', { waitUntil: 'networkidle' });

        for (const grade of sd.grades) {
            const roomName = `${grade} A`;
            const selectKelas = page.locator('select[name="kelas"]');
            const optVal = await selectKelas.locator('option').evaluateAll((opts, target) => {
                const m = opts.find((o) => {
                    const txt = (o.textContent || '').trim();
                    return txt === target || txt.startsWith(`${target} `) || txt.startsWith(`${target}(`);
                });
                return m ? m.value : '';
            }, roomName);

            expect(optVal, `Rombel ${roomName} harus ada di dropdown /guru/mengajar`).not.toBe('');
            if ((await selectKelas.inputValue()) !== optVal) {
                await Promise.all([
                    page.waitForNavigation({ waitUntil: 'networkidle' }),
                    selectKelas.selectOption(optVal),
                ]);
            }

            const subRow = page.locator('tr', { hasText: sd.manualSubject.name }).first();
            await selectOptionContaining(subRow.locator('select[name^="teachers["]'), sd.teachers.utama.name);
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                page.locator('button[type="submit"]:has-text("Simpan Pengampu")').click(),
            ]);
            await assertToast(page, 'berhasil');
        }

        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-ACAD-005');
    });
});
