import path from 'node:path';
import { writeTestCsv } from '../lib/helpers.mjs';

export async function runPhase04GradingAndHomeroom(e2e, state) {
    await e2e.phase('Fase 4: Semua Rangkap Jabatan (Ekskul, Guru+Proktor, Guru+Admin, Guru+Walas+Ekskul), Penilaian & Wali Kelas', async () => {
        await e2e.step('Rangkap 1 — Pembina Ekskul murni: akses Hadroh tanpa 403, modal filter & blokir 403 menu Admin/Rapor', async () => {
            await e2e.logout();
            await e2e.login(state.teachers.ekskulOnly.email, state.teachers.ekskulOnly.password);
            await e2e.assertUrlIncludes('/beranda');

            // Cek pembatasan keamanan 403
            await e2e.expectForbidden('/pengguna', 'Pembina Ekskul Murni');
            await e2e.expectForbidden('/akademik', 'Pembina Ekskul Murni');
            await e2e.expectForbidden('/rapor', 'Pembina Ekskul Murni');
            await e2e.expectForbidden('/wali-kelas', 'Pembina Ekskul Murni');

            // Buka menu Ekstrakurikuler di sidebar Guru
            await e2e.goto('/beranda');
            const ekskulDetails = e2e.page.locator('aside details', { hasText: 'Ekstrakurikuler' });
            await ekskulDetails.waitFor({ state: 'visible' });
            if ((await ekskulDetails.getAttribute('open')) === null) {
                await ekskulDetails.locator('> summary').click();
            }
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                ekskulDetails.locator('a', { hasText: 'Hadroh' }).first().click(),
            ]);
            await e2e.assertUrlIncludes('/tugas-tambahan/ekstrakurikuler');

            // Modal Tambah Peserta: filter rombel -> Pilih Semua -> Batal Pilih -> pilih Ahmad & Bilal -> Daftarkan
            await e2e.page.locator('button:has-text("Tambah Peserta")').click();
            const modalPeserta = e2e.page.locator('#modal-tambah-peserta-ekskul');
            await modalPeserta.waitFor({ state: 'visible' });
            await modalPeserta.locator('select').first().selectOption('VII-A');
            await modalPeserta.locator('button:has-text("Pilih Semua Tampil")').click();
            await modalPeserta.locator('button:has-text("Batal Pilih")').click();
            await modalPeserta.locator('tr', { hasText: state.students.ahmad.name }).locator('input[type="checkbox"]').check();
            await modalPeserta.locator('tr', { hasText: state.students.bilal.name }).locator('input[type="checkbox"]').check();

            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalPeserta.locator('button[type="submit"]:has-text("Daftarkan")').click(),
            ]);
            await e2e.assertToast('berhasil');

            // Negatif nilai > 100 di ekskul -> ditolak, lalu nilai valid -> simpan -> keluarkan Bilal
            const ahmadRow = e2e.page.locator('tr', { hasText: state.students.ahmad.name }).first();
            await ahmadRow.locator('input[name$="[score]"]').fill('150');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Nilai Ekskul")').click(),
            ]);
            await e2e.assertValidationError();

            const ahmadRow2 = e2e.page.locator('tr', { hasText: state.students.ahmad.name }).first();
            await ahmadRow2.locator('input[name$="[score]"]').fill('92');
            await ahmadRow2.locator('select[name$="[predicate]"]').selectOption('Sangat Baik');
            await ahmadRow2.locator('input[name$="[note]"]').fill('Vokal utama hadroh aktif');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Nilai Ekskul")').click(),
            ]);
            await e2e.assertToast('disimpan');

            const bilalRow = e2e.page.locator('tr', { hasText: state.students.bilal.name }).first();
            await e2e.confirmDialogCancel(() => bilalRow.locator('button:has-text("Keluarkan")').click());
            await e2e.confirmDialogAccept(() => bilalRow.locator('button:has-text("Keluarkan")').click());
            await e2e.assertToast('dikeluarkan');
        });

        await e2e.step('Rangkap 2 — Guru Mapel + Proktor/TU (Ustadz Fikri): Mode Admin/Guru, Input Fikih VII-B, Kirim & Buka Kunci via Status Nilai', async () => {
            await e2e.logout();
            await e2e.login(state.teachers.fikri.email, state.teachers.fikri.password);

            // Sebagai Proktor di Mode Admin: bisa akses Pengguna & Status Nilai
            await e2e.goto('/pengguna');
            await e2e.page.locator('tr', { hasText: state.teachers.zaki.name }).first().waitFor({ state: 'visible' });

            // Pindah ke Mode Guru via topbar switcher
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('header button:has-text("Mode Guru")').click(),
            ]);

            // Buka Fikih Ibadah -> VII-B dari sidebar Guru
            const fqhDetails = e2e.page.locator('aside details', { hasText: 'Fikih Ibadah' }).first();
            if ((await fqhDetails.getAttribute('open')) === null) {
                await fqhDetails.locator('> summary').click();
            }
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                fqhDetails.locator('a', { hasText: 'VII-B' }).first().click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Penilaian")').first().click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Sumatif")').first().click(),
            ]);
            await e2e.page.locator('button[data-sumatif-open-create]').click();
            const mSum = e2e.page.locator('#modal-tambah-nh');
            await mSum.waitFor({ state: 'visible' });
            await mSum.locator('input[name="tp_number"]').fill('1');
            await mSum.locator('textarea[name="material_summary"]').fill('Thaharah & Wudhu');
            await mSum.locator('input[data-sumatif-bulk]').fill('88');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mSum.locator('form[method="POST"] button[type="submit"]').click(),
            ]);

            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Penilaian")').first().click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("PAS / SAS")').first().click(),
            ]);
            await e2e.page.locator('input[name="bulk_pas"]').fill('90');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[name="action"][value="bulk"]').click(),
            ]);

            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Penilaian")').first().click(),
            ]);
            await e2e.page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
            const mKirim = e2e.page.locator('#modal-kirim-nilai');
            await mKirim.waitFor({ state: 'visible' });
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mKirim.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertToast('Terkirim');

            // Switch balik ke Mode Admin -> buka /rapor/status-nilai filter VII-B -> klik Buka Kunci pada FQH!
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('header button:has-text("Mode Admin")').click(),
            ]);
            await e2e.goto('/rapor/status-nilai');
            const selectKelas = e2e.page.locator('select[name="kelas"]');
            const viiBOpt = await selectKelas.locator('option', { hasText: 'VII-B' }).getAttribute('value');
            if (viiBOpt && (await selectKelas.inputValue()) !== viiBOpt) {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    selectKelas.selectOption(viiBOpt),
                ]);
            }
            const fqhStatusRow = e2e.page.locator('tr', { hasText: 'Fikih Ibadah' }).first();
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                fqhStatusRow.locator('button:has-text("Buka Kunci")').click(),
            ]);
            await e2e.assertToast('dibuka');

            // Balik ke Mode Guru -> edit ulang PAS FQH & Kirim lagi!
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('header button:has-text("Mode Guru")').click(),
            ]);
            await e2e.goto('/penilaian?mapel=FQH&kelas=VII-B');
            await e2e.page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
            await mKirim.waitFor({ state: 'visible' });
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mKirim.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
        });

        await e2e.step('Rangkap 3 — Guru Mapel + Admin RDM + Walas VII-B (Ustadz Rasyid): login NUPTK, switch mode & nilai VII-B', async () => {
            await e2e.logout();
            await e2e.login(state.teachers.rasyid.nuptk, state.teachers.rasyid.password);

            // Switch Mode Admin -> buka Santri accordion -> kembali ke Mode Guru
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('header button:has-text("Mode Admin")').click(),
            ]);
            const santriAccordion = e2e.page.locator('aside details', { hasText: 'Santri' }).first();
            await santriAccordion.waitFor({ state: 'visible' });
            await santriAccordion.locator('> summary').click();
            await santriAccordion.locator('a:has-text("Data Santri")').waitFor({ state: 'visible' });

            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('header button:has-text("Mode Guru")').click(),
            ]);

            // Isi Matematika VII-B & Kirim
            const mtkDetails = e2e.page.locator('aside details', { hasText: 'Matematika' }).first();
            if ((await mtkDetails.getAttribute('open')) === null) {
                await mtkDetails.locator('> summary').click();
            }
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mtkDetails.locator('a', { hasText: 'VII-B' }).first().click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Penilaian")').first().click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Sumatif")').first().click(),
            ]);
            await e2e.page.locator('button[data-sumatif-open-create]').click();
            const mSum = e2e.page.locator('#modal-tambah-nh');
            await mSum.waitFor({ state: 'visible' });
            await mSum.locator('input[name="tp_number"]').fill('1');
            await mSum.locator('textarea[name="material_summary"]').fill('Bilangan Bulat VII-B');
            await mSum.locator('input[data-sumatif-bulk]').fill('86');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mSum.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Penilaian")').first().click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("PAS / SAS")').first().click(),
            ]);
            await e2e.page.locator('input[name="bulk_pas"]').fill('89');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[name="action"][value="bulk"]').click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Penilaian")').first().click(),
            ]);
            await e2e.page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
            const mKirim = e2e.page.locator('#modal-kirim-nilai');
            await mKirim.waitFor({ state: 'visible' });
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mKirim.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
        });

        await e2e.step('Rangkap 4 — Ustadz Zaki (2 Mapel + Walas VII-A + Pramuka): login NIK/NUPTK, sandi hasil reset, Penilaian penuh & Kunci', async () => {
            // Login pakai NIK dengan sandi hasil reset Admin, lalu verifikasi NUPTK juga!
            await e2e.logout();
            await e2e.login(state.teachers.zaki.nik, state.teachers.zaki.password);
            await e2e.assertUrlIncludes('/beranda');
            await e2e.logout();
            await e2e.login(state.teachers.zaki.nuptk, state.teachers.zaki.password);

            // Cek pembatasan keamanan 403 ke menu Admin
            await e2e.expectForbidden('/pengguna', 'Ustadz Zaki (Guru+Walas+Ekskul)');
            await e2e.expectForbidden('/administrasi/backup-restore', 'Ustadz Zaki (Guru+Walas+Ekskul)');
            await e2e.goto('/beranda');

            // 1. Tugas Tambahan Pramuka
            const zakiEkskulDetails = e2e.page.locator('aside details', { hasText: 'Ekstrakurikuler' });
            await zakiEkskulDetails.waitFor({ state: 'visible' });
            if ((await zakiEkskulDetails.getAttribute('open')) === null) {
                await zakiEkskulDetails.locator('> summary').click();
            }
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                zakiEkskulDetails.locator('a', { hasText: 'Pramuka' }).first().click(),
            ]);
            await e2e.page.locator('button:has-text("Tambah Peserta")').click();
            const modalEk = e2e.page.locator('#modal-tambah-peserta-ekskul');
            await modalEk.waitFor({ state: 'visible' });
            await modalEk.locator('tr', { hasText: state.students.ahmad.name }).locator('input[type="checkbox"]').check();
            await modalEk.locator('tr', { hasText: state.students.bilal.name }).locator('input[type="checkbox"]').check();
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalEk.locator('button[type="submit"]:has-text("Daftarkan")').click(),
            ]);
            await e2e.page.locator('tr', { hasText: state.students.ahmad.name }).locator('input[name$="[score]"]').fill('95');
            await e2e.page.locator('tr', { hasText: state.students.ahmad.name }).locator('select[name$="[predicate]"]').selectOption('Sangat Baik');
            await e2e.page.locator('tr', { hasText: state.students.bilal.name }).locator('input[name$="[score]"]').fill('88');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Nilai Ekskul")').click(),
            ]);

            // 2. Penilaian Matematika VII-A: Bobot (negatif 0 -> positif 40/20/40)
            await e2e.goto('/penilaian?mapel=MTK&kelas=VII-A');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Bobot")').first().click(),
            ]);
            await e2e.page.locator('input[name="weight_nh"]').fill('0');
            await e2e.page.locator('input[name="weight_pts"]').fill('0');
            await e2e.page.locator('input[name="weight_pas"]').fill('0');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan")').click(),
            ]);
            await e2e.assertValidationError();

            await e2e.page.locator('input[name="weekly_hours"]').fill('4');
            await e2e.page.locator('input[name="weight_nh"]').fill('40');
            await e2e.page.locator('input[name="weight_pts"]').fill('20');
            await e2e.page.locator('input[name="weight_pas"]').fill('40');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan")').click(),
            ]);
            await e2e.assertToast('Bobot');

            // 3. Sumatif No-Alpine: modal Batal, Tambah TP1, Edit TP1, Tambah TP2, Batal Hapus TP2, Hapus TP2, Excel Negatif & Positif, Switcher Mapel
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Penilaian")').first().click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Sumatif")').first().click(),
            ]);

            const mTambahNh = e2e.page.locator('#modal-tambah-nh');
            await e2e.page.locator('button[data-sumatif-open-create]').click();
            await mTambahNh.waitFor({ state: 'visible' });
            await mTambahNh.locator('button[type="button"]:has-text("Tutup")').click();
            await mTambahNh.waitFor({ state: 'hidden' });

            await e2e.page.locator('button[data-sumatif-open-create]').click();
            await mTambahNh.waitFor({ state: 'visible' });
            await mTambahNh.locator('input[name="tp_number"]').fill('1');
            await mTambahNh.locator('textarea[name="material_summary"]').fill('Persamaan Linear Satu Variabel');
            await mTambahNh.locator('input[name="threshold_score"]').fill('76');
            await mTambahNh.locator('input[data-sumatif-bulk]').fill('84');
            await mTambahNh.locator('input[data-sumatif-search]').fill('Ahmad');
            await mTambahNh.locator('input[data-sumatif-search]').fill('');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mTambahNh.locator('button[type="submit"]:has-text("Simpan")').click(),
            ]);
            await e2e.assertToast('TP 1');

            // Negatif nilai > 100 di inline grid ditolak, lalu simpan valid
            await e2e.page.locator('tr', { hasText: state.students.ahmad.name }).locator('input[name^="scores["]').first().fill('150');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.getByRole('button', { name: 'Simpan Nilai Sumatif', exact: true }).click(),
            ]);
            await e2e.assertValidationError();

            await e2e.page.locator('tr', { hasText: state.students.ahmad.name }).locator('input[name^="scores["]').first().fill('90');
            await e2e.page.locator('tr', { hasText: state.students.bilal.name }).locator('input[name^="scores["]').first().fill('80');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.getByRole('button', { name: 'Simpan Nilai Sumatif', exact: true }).click(),
            ]);
            await e2e.assertToast('disimpan');

            await e2e.page.locator('button[data-sumatif-open-edit]').first().click();
            await mTambahNh.waitFor({ state: 'visible' });
            await mTambahNh.locator('textarea[name="material_summary"]').fill('Persamaan & Pertidaksamaan Linear');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mTambahNh.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertToast('diperbarui');

            await e2e.page.locator('button[data-sumatif-open-create]').click();
            await mTambahNh.waitFor({ state: 'visible' });
            await mTambahNh.locator('input[name="tp_number"]').fill('2');
            await mTambahNh.locator('textarea[name="material_summary"]').fill('TP Sementara Hapus');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mTambahNh.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            const delTp2Btn = e2e.page.locator('button[aria-label="Hapus TP 2"]');
            await e2e.confirmDialogCancel(() => delTp2Btn.click());
            await e2e.confirmDialogAccept(() => delTp2Btn.click());
            await e2e.assertToast('dihapus');

            // Excel dropdown: Export, Negatif Import Invalid & Positif Import CSV
            await e2e.downloadAndVerify(
                () => e2e.openDropdownAndClick('aksi-excel-sumatif', 'Download Template / Export'),
                '.xlsx',
            );
            await e2e.openDropdownAndClick('aksi-excel-sumatif', 'Import Nilai Excel');
            const mImpSum = e2e.page.locator('#modal-import-sumatif');
            await mImpSum.waitFor({ state: 'visible' });
            await mImpSum.locator('input[name="excel_file"]').setInputFiles(state.files.invalidUpload);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mImpSum.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertValidationError();

            await e2e.openDropdownAndClick('aksi-excel-sumatif', 'Import Nilai Excel');
            await mImpSum.waitFor({ state: 'visible' });
            const sumCsv = writeTestCsv(
                path.join(e2e.fixturesDir, 'import-sumatif.csv'),
                ['NIS', 'NISN', 'Nama Santri', 'L/P', 'TP 1'],
                [
                    [state.students.ahmad.nis, state.students.ahmad.nisn, state.students.ahmad.name, 'L', '92'],
                    [state.students.bilal.nis, state.students.bilal.nisn, state.students.bilal.name, 'L', '82'],
                ],
            );
            await mImpSum.locator('input[name="excel_file"]').setInputFiles(sumCsv);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mImpSum.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertToast('sumatif');

            // Switcher Mapel harus tetap di /penilaian/sumatif
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('select[name="mapel"]').selectOption('ARB'),
            ]);
            await e2e.assertUrlIncludes('/penilaian/sumatif');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('select[name="mapel"]').selectOption('MTK'),
            ]);

            // 4. PAS / SAS: Enter-Check + Export + Import CSV
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Kembali")').click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("PAS / SAS")').click(),
            ]);

            const ahmadPasInput = e2e.page.locator('tr', { hasText: state.students.ahmad.name }).locator('input[name^="pas["]');
            await ahmadPasInput.fill('91');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                ahmadPasInput.press('Enter'),
            ]);
            const valueAfterEnter = await e2e.page.locator('tr', { hasText: state.students.ahmad.name }).locator('input[name^="pas["]').inputValue();
            if (valueAfterEnter !== '91') {
                throw new Error(`Bug Enter pada form SAS! Nilai PAS Ahmad berubah jadi "${valueAfterEnter}"`);
            }

            await e2e.page.locator('tr', { hasText: state.students.ahmad.name }).locator('input[name^="pts["]').fill('88');
            await e2e.page.locator('tr', { hasText: state.students.bilal.name }).locator('input[name^="pts["]').fill('80');
            await e2e.page.locator('tr', { hasText: state.students.bilal.name }).locator('input[name^="pas["]').fill('84');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[name="action"][value="save"]').last().click(),
            ]);
            await e2e.assertToast('disimpan');

            await e2e.downloadAndVerify(() => e2e.page.locator('a:has-text("Download Template / Export Excel")').click(), '.xlsx');
            await e2e.page.getByRole('button', { name: 'Import Excel', exact: true }).click();
            const mImpSas = e2e.page.locator('#modal-import-sas');
            await mImpSas.waitFor({ state: 'visible' });
            const sasCsv = writeTestCsv(
                path.join(e2e.fixturesDir, 'import-sas.csv'),
                ['NIS', 'NISN', 'Nama Santri', 'L/P', 'PTS', 'PAS / SAS'],
                [
                    [state.students.ahmad.nis, state.students.ahmad.nisn, state.students.ahmad.name, 'L', '89', '93'],
                    [state.students.bilal.nis, state.students.bilal.nisn, state.students.bilal.name, 'L', '81', '85'],
                ],
            );
            await mImpSas.locator('input[name="excel_file"]').setInputFiles(sasCsv);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mImpSas.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertToast('PTS/PAS');

            // 5. Capaian + Kirim & Kunci Nilai + pastikan UI terkunci saat sudah dikirim!
            await e2e.goto('/penilaian?mapel=MTK&kelas=VII-A');
            await e2e.page.locator('button:has-text("Capaian Kompetensi")').click();
            const mCap = e2e.page.locator('#modal-capaian-kompetensi');
            await mCap.waitFor({ state: 'visible' });
            await mCap.locator('textarea').first().fill('Ananda menunjukkan penguasaan aljabar sangat baik.');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mCap.locator('button[name="action"][value="save"]').click(),
            ]);
            await e2e.assertToast('Capaian');

            await e2e.page.locator('button:has-text("Capaian Kompetensi")').click();
            await mCap.waitFor({ state: 'visible' });
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mCap.locator('button[name="action"][value="reset_all"]').click(),
            ]);
            await e2e.assertToast('otomatis');

            await e2e.page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
            const mKirim = e2e.page.locator('#modal-kirim-nilai');
            await mKirim.waitFor({ state: 'visible' });
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mKirim.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertToast('Terkirim');

            // Cek halaman sumatif setelah terkirim harus terkunci (tombol Tambah Nilai tidak ada)
            await e2e.goto('/penilaian/sumatif?mapel=MTK&kelas=VII-A');
            if (await e2e.page.locator('button[data-sumatif-open-create]').count()) {
                throw new Error('Tombol Tambah Nilai masih muncul setelah nilai dikirim & dikunci!');
            }

            // 6. Isi & Kirim Bahasa Arab VII-A
            await e2e.goto('/penilaian/sumatif?mapel=ARB&kelas=VII-A');
            await e2e.page.locator('button[data-sumatif-open-create]').click();
            await mTambahNh.waitFor({ state: 'visible' });
            await mTambahNh.locator('input[name="tp_number"]').fill('1');
            await mTambahNh.locator('textarea[name="material_summary"]').fill('Hiwar & Mufradat Dasar');
            await mTambahNh.locator('input[data-sumatif-bulk]').fill('88');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mTambahNh.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.goto('/penilaian/sas?mapel=ARB&kelas=VII-A');
            await e2e.page.locator('input[name="bulk_pas"]').fill('90');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[name="action"][value="bulk"]').click(),
            ]);
            await e2e.goto('/penilaian?mapel=ARB&kelas=VII-A');
            await e2e.page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
            await mKirim.waitFor({ state: 'visible' });
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mKirim.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
        });

        await e2e.step('Wali Kelas VII-A: Lengkapi Biodata, Absensi (+ validasi > 200), Prestasi, Catatan & Buka Kunci Mapel', async () => {
            await e2e.goto('/wali-kelas/santri');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('tr', { hasText: state.students.ahmad.name }).locator('a:has-text("Lengkapi Biodata")').click(),
            ]);
            await e2e.page.locator('textarea[name="address"]').fill('Jl. Pesantren No. 1, Cimahi Utara');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan")').click(),
            ]);
            await e2e.assertToast('berhasil');

            // Absensi: negatif > 200 -> valid
            await e2e.goto('/wali-kelas/absensi-kepribadian');
            const ahmadAbs = e2e.page.locator('tr', { hasText: state.students.ahmad.name });
            await ahmadAbs.locator('input[name$="[sick]"]').fill('250');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Absensi")').click(),
            ]);
            await e2e.assertValidationError();

            const ahmadAbs2 = e2e.page.locator('tr', { hasText: state.students.ahmad.name });
            await ahmadAbs2.locator('input[name$="[sick]"]').fill('1');
            await ahmadAbs2.locator('input[name$="[permission]"]').fill('2');
            await ahmadAbs2.locator('input[name$="[absent]"]').fill('0');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Absensi")').click(),
            ]);
            await e2e.assertToast('disimpan');

            // Prestasi: tutup modal via Tutup -> tambah -> batal hapus & hapus
            await e2e.goto('/wali-kelas/prestasi');
            const mPrest = e2e.page.locator('#modal-tambah-prestasi');
            await e2e.page.locator('button:has-text("Tambah Prestasi")').click();
            await mPrest.waitFor({ state: 'visible' });
            await mPrest.locator('button[type="button"]:has-text("Tutup")').click();
            await mPrest.waitFor({ state: 'hidden' });

            for (const pres of [
                { student: state.students.ahmad.name, type: 'Akademik', title: 'Juara 1 KSM Matematika Tingkat Kota' },
                { student: state.students.bilal.name, type: 'Non-Akademik', title: 'Prestasi Uji Hapus' },
            ]) {
                await e2e.page.locator('button:has-text("Tambah Prestasi")').click();
                await mPrest.waitFor({ state: 'visible' });
                const stOpt = await mPrest.locator('select[name="student_id"] option', { hasText: pres.student }).getAttribute('value');
                await mPrest.locator('select[name="student_id"]').selectOption(stOpt);
                await mPrest.locator('select[name="type"]').selectOption(pres.type);
                await mPrest.locator('textarea[name="title"]').fill(pres.title);
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    mPrest.locator('form[method="POST"] button[type="submit"]').click(),
                ]);
            }
            const delPresRow = e2e.page.locator('tr', { hasText: 'Prestasi Uji Hapus' }).first();
            await e2e.confirmDialogCancel(() => delPresRow.locator('button:has-text("Hapus")').click());
            await e2e.confirmDialogAccept(() => delPresRow.locator('button:has-text("Hapus")').click());
            await e2e.assertToast('dihapus');

            // Catatan Wali Kelas + Live Search
            await e2e.goto('/wali-kelas/catatan');
            await e2e.page.locator('input[name="search_catatan"]').fill('Bilal');
            await e2e.page.locator('input[name="search_catatan"]').fill('');
            await e2e.page.locator('tr', { hasText: state.students.ahmad.name }).locator('textarea[name^="notes["]').fill('Pertahankan prestasi akademik dan hafalan Al-Quran.');
            await e2e.page.locator('tr', { hasText: state.students.bilal.name }).locator('textarea[name^="notes["]').fill('Tingkatkan kedisiplinan murojaah harian.');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"][form="form-catatan-walas"]').click(),
            ]);
            await e2e.assertToast('disimpan');

            // Buka Kunci Bahasa Arab dari Workspace Walas lalu kirim lagi
            await e2e.goto('/wali-kelas');
            const arbStatusRow = e2e.page.locator('tr', { hasText: 'Bahasa Arab' }).first();
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                arbStatusRow.locator('button:has-text("Buka Kunci")').click(),
            ]);
            await e2e.assertToast('dibuka');

            await e2e.goto('/penilaian?mapel=ARB&kelas=VII-A');
            await e2e.page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
            const mKirim = e2e.page.locator('#modal-kirim-nilai');
            await mKirim.waitFor({ state: 'visible' });
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mKirim.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
        });
    });
}
