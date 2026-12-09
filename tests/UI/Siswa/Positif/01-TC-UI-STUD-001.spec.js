import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    confirmDialogAccept,
    loadQaData,
    openDropdownAndClick,
    selectExactOption,
} from '../../helpers/qaContext.mjs';
import { ensureSdWorkspaceReady } from '../../helpers/qaFlows.mjs';

test('TC-UI-STUD-001: Tambah siswa manual (Terima di Kelas dinamis) & hapus siswa dummy', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;
    const entryGrade = sd.grades[0];
    const entryRoom = `${entryGrade} A`;

    await test.step('Siapkan workspace SD dan buka /santri', async () => {
        await ensureSdWorkspaceReady(page, data);
        await page.goto('/santri', { waitUntil: 'networkidle' });
    });

    await test.step('Cek opsi Terima di Kelas sesuai jenjang SD lalu simpan siswa manual & dummy', async () => {
        const modalAdd = page.locator('#modal-tambah-santri');
        for (const st of [
            sd.manualStudent,
            { nis: '19999', nisn: '001999900', name: 'Siswa Dummy Hapus', gender: 'L', room: entryRoom, acceptedGrade: entryGrade },
        ]) {
            await page.locator('button:has-text("Tambah Santri")').click();
            await modalAdd.waitFor({ state: 'visible' });
            const gradeOpts = (await modalAdd.locator('select[name="accepted_grade"] option').allInnerTexts()).map((t) => t.trim());
            expect(gradeOpts.some((o) => o === entryGrade || o.includes(entryGrade))).toBe(true);

            await modalAdd.locator('input[name="nis"]').fill(st.nis);
            await modalAdd.locator('input[name="nisn"]').fill(st.nisn);
            await selectExactOption(modalAdd.locator('select[name="classroom_id"]'), st.room);
            await modalAdd.locator('input[name="name"]').fill(st.name);
            await modalAdd.locator('select[name="gender"]').selectOption(st.gender);
            await modalAdd.locator('select[name="accepted_grade"]').selectOption(st.acceptedGrade);
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalAdd.locator('button[type="submit"]:has-text("Simpan")').click(),
            ]);
            await assertToast(page, st.name);
        }
    });

    await test.step('Hapus siswa dummy melalui dialog konfirmasi', async () => {
        const dummyRow = page.locator('tr', { hasText: 'Siswa Dummy Hapus' }).first();
        const ddId = await dummyRow.locator('button[popovertarget]').getAttribute('popovertarget');
        await confirmDialogAccept(page, () => openDropdownAndClick(page, ddId, 'Hapus Santri'));
        await assertToast(page, 'dihapus');
        await assertNoBrokenUi(page);
        await attachScreenshot(page, testInfo, 'TC-UI-STUD-001');
    });
});
