import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    confirmDialogAccept,
    ensureAdminSession,
    loadQaData,
    openDropdownAndClick,
    restoreDbSnapshot,
    selectOptionContaining,
} from '../../helpers/qaContext.mjs';

test('TC-UI-ACAD-002: Tambah kelompok mapel, tambah mapel manual & Samakan KKM per jenjang lalu hapus dummy', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const entryGrade = sd.grades[0];

    await test.step('Pulihkan baseline SD dan tambahkan kelompok mapel di /lembaga/mapel?tab=kelompok', async () => {
        restoreDbSnapshot('sd-base');
        await ensureAdminSession(page, sd.proktor);
        await page.goto('/lembaga/mapel?tab=kelompok', { waitUntil: 'networkidle' });
        const modalGrp = page.locator('#modal-tambah-kelompok');
        for (const [idx, grpName] of data.subjectGroups.entries()) {
            await page.locator('button:has-text("Tambah Kelompok")').click();
            await modalGrp.waitFor({ state: 'visible' });
            await modalGrp.locator('input[name="name"]').fill(grpName);
            await modalGrp.locator('input[name="sort_order"]').fill(String(idx + 1));
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalGrp.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
        }
    });

    await test.step('Buka /lembaga/mapel, verifikasi 6 input KKM tingkat SD dan klik Samakan KKM', async () => {
        await page.goto('/lembaga/mapel', { waitUntil: 'networkidle' });
        const modalSub = page.locator('#modal-tambah-mapel');
        for (const sub of [sd.manualSubject, { code: 'TMP', name: 'Mapel Hapus Sementara', kkm: '70' }]) {
            await page.locator('button:has-text("Tambah Mata Pelajaran")').click();
            await modalSub.waitFor({ state: 'visible' });
            await expect(modalSub.locator('input[name^="kkm_by_level["]')).toHaveCount(sd.grades.length);
            await modalSub.locator('input[name="code"]').fill(sub.code);
            await selectOptionContaining(modalSub.locator('select[name="subject_group_id"]'), 'Kelompok Umum');
            await modalSub.locator('input[name="name"]').fill(sub.name);
            await modalSub.locator(`input[name="kkm_by_level[${entryGrade}]"]`).fill(sub.kkm);
            await modalSub.locator('button:has-text("Samakan KKM")').click();
            for (const g of sd.grades) {
                await expect(modalSub.locator(`input[name="kkm_by_level[${g}]"]`)).toHaveValue(sub.kkm);
            }
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalSub.locator('button[type="submit"]:has-text("Simpan")').click(),
            ]);
            await assertToast(page, sub.name);
        }
    });

    await test.step('Hapus mapel dummy TMP melalui dialog konfirmasi', async () => {
        const tmpRow = page.locator('tr', { hasText: 'TMP' }).first();
        const ddId = await tmpRow.locator('button[popovertarget]').getAttribute('popovertarget');
        await confirmDialogAccept(page, () => openDropdownAndClick(page, ddId, 'Hapus Mapel'));
        await assertToast(page, 'dihapus');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-ACAD-002');
    });
});
