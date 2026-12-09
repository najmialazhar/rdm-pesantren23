import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    confirmDialogAccept,
    loadQaData,
    openDropdownAndClick,
    selectOptionContaining,
} from '../../helpers/qaContext.mjs';
import { createAcademicYearsViaUi, setupSchoolViaUi } from '../../helpers/qaFlows.mjs';

test.use({ storageState: { cookies: [], origins: [] } });

test('TC-UI-ACAD-004: Buat rombel acak I–VI, VII–IX, X–XII, edit/hapus dummy, cek urutan asli & tetapkan Walas', async ({ page }, testInfo) => {
    test.setTimeout(240_000);
    const data = loadQaData();

    for (const slug of ['sd', 'mts', 'sma']) {
        const scenario = data.scenarios[slug];

        await test.step(`[${slug.toUpperCase()}] Setup jenjang, tahun pelajaran aktif & 1 guru`, async () => {
            await setupSchoolViaUi(page, scenario);
            await createAcademicYearsViaUi(page, data.academic);

            await page.goto('/pengguna', { waitUntil: 'networkidle' });
            const modalUser = page.locator('#modal-tambah-pengguna');
            await page.locator('button:has-text("Tambah Pengguna")').click();
            await modalUser.waitFor({ state: 'visible' });
            await modalUser.locator('input[name="name"]').fill(scenario.teachers.utama.name);
            await modalUser.locator('input[name="email"]').fill(scenario.teachers.utama.email);
            await modalUser.locator('input[name="nuptk"]').fill(scenario.teachers.utama.nuptk);
            await modalUser.locator('input[name="nik"]').fill(scenario.teachers.utama.nik);
            await modalUser.locator('input[name="password"]').fill(scenario.teachers.utama.pass);
            await modalUser.locator('input[name="password_confirmation"]').fill(scenario.teachers.utama.pass);
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalUser.locator('button[type="submit"]:has-text("Simpan Akun")').click(),
            ]);
        });

        await test.step(`[${slug.toUpperCase()}] Buat rombel dengan urutan terbalik/acak, edit & hapus dummy`, async () => {
            await page.goto('/lembaga/kelas', { waitUntil: 'networkidle' });
            const modalKls = page.locator('#modal-tambah-kelas');
            for (const room of scenario.createRooms) {
                await page.locator('button:has-text("Tambah Rombel")').click();
                await modalKls.waitFor({ state: 'visible' });
                await modalKls.locator('select[name="grade_level"]').selectOption(room.grade);
                await modalKls.locator('input[name="name"]').fill(room.name);
                await Promise.all([
                    page.waitForNavigation({ waitUntil: 'networkidle' }),
                    modalKls.locator('form[method="POST"] button[type="submit"]').click(),
                ]);
                await assertToast(page, room.name);
            }

            const dummyRow = page.locator('tr', { hasText: scenario.dummyRoomEdit.from }).first();
            const ddId = await dummyRow.locator('button[popovertarget]').getAttribute('popovertarget');
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                openDropdownAndClick(page, ddId, 'Ubah Rombel'),
            ]);
            await page.locator('input[name="name"]').fill(scenario.dummyRoomEdit.to);
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                page.locator('button[type="submit"]:has-text("Simpan Perubahan")').click(),
            ]);

            const dummyRow2 = page.locator('tr', { hasText: scenario.dummyRoomEdit.to }).first();
            const ddId2 = await dummyRow2.locator('button[popovertarget]').getAttribute('popovertarget');
            await confirmDialogAccept(page, () => openDropdownAndClick(page, ddId2, 'Hapus Rombel'));
            await assertToast(page, 'dihapus');
        });

        await test.step(`[${slug.toUpperCase()}] Verifikasi urutan tabel rombel asli dan tetapkan Wali Kelas`, async () => {
            const actualOrder = (await page.locator('table tbody tr td:first-child').allInnerTexts()).map((t) => t.trim());
            expect(actualOrder).toEqual(scenario.expectedRoomOrder);

            const entryRoom = `${scenario.grades[0]} A`;
            const entryRow = page.locator('tr', { hasText: entryRoom }).first();
            await selectOptionContaining(entryRow.locator('select[name^="homerooms["]'), scenario.teachers.utama.name);
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                page.locator('button[type="submit"]:has-text("Simpan Pengaturan Rombel")').click(),
            ]);
            await assertToast(page, 'berhasil');
            await assertNoBrokenUi(page);
            await attachScreenshot(page, testInfo, `TC-UI-ACAD-004-${slug}`);
        });
    }
});
