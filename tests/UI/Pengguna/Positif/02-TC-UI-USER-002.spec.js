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
} from '../../helpers/qaContext.mjs';

test('TC-UI-USER-002: Tambah akun guru, lihat kata sandi bawaan dan hapus akun dummy', async ({ page }, testInfo) => {
    const data = loadQaData();
    const sd = data.scenarios.sd;

    await test.step('Pulihkan baseline SD dan buka halaman /pengguna', async () => {
        restoreDbSnapshot('sd-base');
        await ensureAdminSession(page, sd.proktor);
        await page.goto('/pengguna', { waitUntil: 'networkidle' });
    });

    await test.step('Tambah akun guru utama dan akun dummy tanpa sandi custom', async () => {
        const modalUser = page.locator('#modal-tambah-pengguna');
        const users = [
            { ...sd.teachers.utama },
            { name: 'Akun Dummy Hapus', email: 'dummy.sd@contoh.test', nuptk: '7900000199', nik: '3209000000000199', pass: '' },
        ];

        for (const u of users) {
            await page.locator('button:has-text("Tambah Pengguna")').click();
            await modalUser.waitFor({ state: 'visible' });
            await modalUser.locator('input[name="name"]').fill(u.name);
            await modalUser.locator('input[name="email"]').fill(u.email);
            await modalUser.locator('input[name="nuptk"]').fill(u.nuptk);
            await modalUser.locator('input[name="nik"]').fill(u.nik);
            if (u.pass) {
                await modalUser.locator('input[name="password"]').fill(u.pass);
                await modalUser.locator('input[name="password_confirmation"]').fill(u.pass);
            }
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalUser.locator('button[type="submit"]:has-text("Simpan Akun")').click(),
            ]);
            await assertToast(page, u.name);
        }
    });

    await test.step('Klik ikon mata (Lihat kata sandi) pada akun dummy dan verifikasi sandi bawaan', async () => {
        const dummyRow = page.locator('tr', { hasText: 'Akun Dummy Hapus' }).first();
        await dummyRow.locator('button[aria-label="Lihat kata sandi"]').click();
        await expect(dummyRow.getByText(sd.defaultUserPass, { exact: false })).toBeVisible();
        await attachScreenshot(page, testInfo, 'TC-UI-USER-002-lihat-sandi');
    });

    await test.step('Hapus akun dummy melalui dialog konfirmasi', async () => {
        const dummyRow = page.locator('tr', { hasText: 'Akun Dummy Hapus' }).first();
        const ddId = await dummyRow.locator('button[popovertarget]').getAttribute('popovertarget');
        await confirmDialogAccept(page, () => openDropdownAndClick(page, ddId, 'Hapus Akun'));
        await assertToast(page, 'dihapus');
        await assertNoBrokenUi(page);
    });
});
