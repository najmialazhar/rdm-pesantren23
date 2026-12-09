import fs from 'node:fs';

export async function runPhase05ReportsBackupArchive(e2e, state) {
    await e2e.phase('Fase 5: Rapor (Filter + 8 PDF + Watermark), Mudir, Backup/Restore, Tinggal Kelas & Arsip', async () => {
        await e2e.step('Leger & Cetak Rapor (Walas VII-A): Isolasi kelas binaan, Cari/Reset, Legger Excel & seluruh 8 Cetak PDF', async () => {
            await e2e.goto('/rapor');

            // Wali Kelas VII-A hanya boleh melihat kelas VII-A binaannya (VII-B milik wali lain tidak muncul)
            if (await e2e.page.locator('select[name="kelas"] option', { hasText: 'VII-B' }).count()) {
                throw new Error('Wali Kelas VII-A seharusnya tidak melihat rombel VII-B di daftar Cetak Rapor!');
            }

            // Search santri Ahmad -> Reset
            await e2e.page.locator('input[name="q"]').fill('Ahmad');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Cari")').click(),
            ]);
            await e2e.page.locator('tr', { hasText: state.students.ahmad.name }).first().waitFor({ state: 'visible' });
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Reset")').click(),
            ]);

            // Uji 6 cetak per-santri pada Ahmad + cek watermark + alamat + Bandung Barat
            const ahmadRow = e2e.page.locator('tr', { hasText: state.students.ahmad.name }).first();
            await e2e.openPrintTabAndVerify(() => ahmadRow.locator('a:has-text("Nilai")').click(), [state.students.ahmad.name, 'Matematika', 'ASLI MTs E2E']);
            await e2e.openPrintTabAndVerify(
                () => ahmadRow.locator('a:has-text("Rapor")').click(),
                [state.students.ahmad.name, state.school.address, 'Bandung Barat', 'ASLI MTs E2E'],
            );
            await e2e.openPrintTabAndVerify(() => ahmadRow.locator('a:has-text("Rekap")').click(), [state.students.ahmad.name]);

            const aksiId = await ahmadRow.locator('button[popovertarget]').getAttribute('popovertarget');
            await e2e.openPrintTabAndVerify(() => e2e.openDropdownAndClick(aksiId, 'Sampul'), [state.students.ahmad.name, 'Bandung Barat']);
            await e2e.openPrintTabAndVerify(() => e2e.openDropdownAndClick(aksiId, 'Identitas'), [state.students.ahmad.name, state.school.address, 'Bandung Barat']);
            await e2e.openPrintTabAndVerify(() => e2e.openDropdownAndClick(aksiId, 'Lampiran'), [state.students.ahmad.name]);

            // Uji 5 tombol cetak batch + Legger Excel
            await e2e.openPrintTabAndVerify(() => e2e.page.getByRole('link', { name: 'Semua Rapor', exact: true }).click(), [state.students.ahmad.name, state.students.bilal.name]);
            await e2e.openPrintTabAndVerify(() => e2e.page.getByRole('link', { name: 'Semua Nilai', exact: true }).click(), [state.students.ahmad.name]);
            await e2e.openPrintTabAndVerify(() => e2e.page.locator('a[href$="/sampul"]').first().click(), [state.students.ahmad.name]);
            await e2e.openPrintTabAndVerify(() => e2e.page.locator('a[href$="/biodata"]').first().click(), [state.students.ahmad.name]);
            await e2e.openPrintTabAndVerify(() => e2e.page.getByRole('link', { name: 'Legger PDF', exact: true }).click(), [state.students.ahmad.name]);
            await e2e.downloadAndVerify(() => e2e.page.getByRole('link', { name: 'Legger Excel', exact: true }).click(), '.xlsx');
        });

        await e2e.step('Mudir (Monitoring): hanya Leger & Status Nilai tampil, tombol PDF disembunyikan, rute PDF & Admin diblokir 403', async () => {
            await e2e.logout();
            await e2e.login(state.teachers.mudir.email, state.teachers.mudir.password);
            await e2e.assertUrlIncludes('/beranda');

            await e2e.goto('/rapor/status-nilai');
            const selectKelasStatus = e2e.page.locator('select[name="kelas"]');
            const viiAStatusOpt = await selectKelasStatus.locator('option', { hasText: 'VII-A' }).getAttribute('value');
            if (viiAStatusOpt && (await selectKelasStatus.inputValue()) !== viiAStatusOpt) {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    selectKelasStatus.selectOption(viiAStatusOpt),
                ]);
            }
            await e2e.page.locator('table').first().getByText('Matematika').first().waitFor({ state: 'visible' });

            await e2e.goto('/rapor');
            if ((await e2e.page.locator('select[name="tingkat"]').inputValue()) !== 'VII') {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('select[name="tingkat"]').selectOption('VII'),
                ]);
            }
            const viiAMudirOpt = await e2e.page.locator('select[name="kelas"] option', { hasText: 'VII-A' }).getAttribute('value');
            if ((await e2e.page.locator('select[name="kelas"]').inputValue()) !== viiAMudirOpt) {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('select[name="kelas"]').selectOption(viiAMudirOpt),
                ]);
            }
            await e2e.page.getByText(state.students.ahmad.name).first().waitFor({ state: 'visible' });
            // Pastikan Mudir tanpa report_cards.pdf.export TIDAK melihat tombol PDF batch, namun Legger tetap ada
            await e2e.page.getByRole('link', { name: 'Legger Excel', exact: true }).waitFor({ state: 'visible' });
            if (await e2e.page.getByRole('link', { name: 'Semua Rapor', exact: true }).count()) {
                throw new Error('Tombol Semua Rapor tetap muncul untuk akun Mudir yang tidak punya izin export PDF!');
            }

            await e2e.expectForbidden('/rapor/cetak/kelas/1/rapor', 'Mudir (tanpa izin PDF)');
            await e2e.expectForbidden('/pengguna', 'Mudir');
            await e2e.expectForbidden('/administrasi/backup-restore', 'Mudir');
        });

        await e2e.step('Proktor: Kartu Statistik Dashboard, Pencarian, /santri/naik-kelas & Backup/Restore (.rdm + invalid)', async () => {
            await e2e.logout();
            await e2e.login(state.proktor.email, state.proktor.password);

            // Uji klik salah satu kartu statistik Dashboard Admin -> menuju modul target -> kembali
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('main a[href*="/santri"]').first().click(),
            ]);
            await e2e.assertUrlIncludes('/santri');
            await e2e.goto('/beranda');

            await e2e.page.locator('input[name="q"]').fill('Proktor');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Cari")').click(),
            ]);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('a:has-text("Reset")').click(),
            ]);

            // Cek switcher Tingkat & Kelas di /rapor dari sisi Admin/Proktor (VII -> VII-B)
            await e2e.goto('/rapor');
            if ((await e2e.page.locator('select[name="tingkat"]').inputValue()) !== 'VII') {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('select[name="tingkat"]').selectOption('VII'),
                ]);
            }
            const viiBReportOpt = await e2e.page.locator('select[name="kelas"] option', { hasText: 'VII-B' }).getAttribute('value');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('select[name="kelas"]').selectOption(viiBReportOpt),
            ]);
            await e2e.page.locator('tr', { hasText: state.students.citra.name }).first().waitFor({ state: 'visible' });

            // Cek rute redirect /santri/naik-kelas
            await e2e.goto('/santri/naik-kelas');
            await e2e.assertUrlIncludes('/akademik');

            // Backup & Restore (.rdm): negatif invalid file + positif buat/unduh/batal/pulihkan
            await e2e.goto('/administrasi/backup-restore');
            await e2e.page.locator('input[name="backup_file"]').setInputFiles(state.files.invalidUpload);
            await e2e.confirmDialogAccept(() => e2e.page.locator('button[type="submit"]:has-text("Pulihkan Data")').click());
            await e2e.assertValidationError();

            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Buat Backup Sekarang")').click(),
            ]);
            await e2e.assertToast('Cadangan');

            const downloadedBackup = await e2e.downloadAndVerify(
                () => e2e.page.locator('a:has-text("Unduh")').first().click(),
                '.rdm',
            );
            const rawJson = JSON.parse(fs.readFileSync(downloadedBackup.path, 'utf8'));
            if (!rawJson.app_version || !rawJson.tables || !rawJson.tables.students) {
                throw new Error('Isi file cadangan .rdm tidak valid atau tidak memiliki app_version/tables.');
            }
            state.files.backupArchive = downloadedBackup.path;

            await e2e.page.locator('input[name="backup_file"]').setInputFiles(downloadedBackup.path);
            await e2e.confirmDialogCancel(() => e2e.page.locator('button[type="submit"]:has-text("Pulihkan Data")').click());
            await e2e.confirmDialogAccept(() => e2e.page.locator('button[type="submit"]:has-text("Pulihkan Data")').click());
            await e2e.assertToast('dipulihkan');
        });

        await e2e.step('Semester Genap -> Transisi Tahun Ajaran Baru (+ Negatif & Bilal Tinggal Kelas) -> Verifikasi Naik Kelas & Arsip Rapor', async () => {
            // 1. Pindah ke Semester Genap di tab Pengaturan
            await e2e.goto('/akademik');
            const formAktif = e2e.page.locator('form[action*="aktifkan-pilihan"]');
            await formAktif.locator('select[name="academic_year"]').selectOption(state.periods.initialYear);
            await formAktif.locator('select[name="semester"]').selectOption('genap');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                formAktif.locator('button[type="submit"]:has-text("Simpan Pengaturan")').click(),
            ]);
            await e2e.assertToast('Genap');

            // 2. Negatif konfirmasi ketik tahun salah pada form Transisi
            await e2e.goto('/akademik?tab=tahun-pelajaran');
            const formTransition = e2e.page.locator('form[action*="tahun-ajaran-baru"]');
            await formTransition.locator('select[name="academic_year"]').selectOption(state.periods.nextYear);
            await formTransition.locator('select[name="semester"]').selectOption('ganjil');
            await formTransition.locator('input[name="confirm_academic_year"]').fill('SALAH-TA');
            await e2e.confirmDialogAccept(() => formTransition.locator('button[type="submit"]:has-text("Proses & Aktifkan Tahun Ajaran Baru")').click());
            await e2e.assertValidationError();

            // 3. Positif Transisi: centang Bilal Santri Dua sebagai Tinggal Kelas!
            await formTransition.locator('select[name="academic_year"]').selectOption(state.periods.nextYear);
            await formTransition.locator('select[name="semester"]').selectOption('ganjil');
            await formTransition.locator('input[name="confirm_academic_year"]').fill(state.periods.nextYear);

            const retainDetails = formTransition.locator('details', { hasText: 'Pengecualian Tinggal Kelas' });
            await retainDetails.locator('> summary').click();
            await retainDetails.locator('label', { hasText: state.students.bilal.name }).locator('input[type="checkbox"]').check();

            await e2e.confirmDialogAccept(() => formTransition.locator('button[type="submit"]:has-text("Proses & Aktifkan Tahun Ajaran Baru")').click());
            await e2e.assertToast('berhasil');

            const sidebarText = await e2e.page.locator('aside').innerText();
            if (!sidebarText.includes(state.periods.nextYear)) {
                throw new Error(`Periode aktif di sidebar belum berubah menjadi ${state.periods.nextYear}`);
            }

            // Verifikasi hasil kenaikan: Ahmad di VIII-A, Bilal tetap di VII-A
            await e2e.goto('/santri');
            const ahmadAfter = e2e.page.locator('tr', { hasText: state.students.ahmad.name }).first();
            const bilalAfter = e2e.page.locator('tr', { hasText: state.students.bilal.name }).first();
            if (!(await ahmadAfter.innerText()).includes('VIII-A')) {
                throw new Error('Ahmad seharusnya naik ke VIII-A setelah transisi tahun ajaran baru.');
            }
            if (!(await bilalAfter.innerText()).includes('VII-A')) {
                throw new Error('Bilal seharusnya tetap di VII-A karena dicentang tinggal kelas.');
            }

            // 4. Verifikasi Arsip Rapor (switch periode Ganjil/Genap, cari, PDF & Legger Excel)
            await e2e.goto('/rapor/arsip');
            await e2e.assertToast(state.periods.initialYear);
            const ganjilArchiveOpt = await e2e.page.locator('select[name="periode"] option', { hasText: 'Ganjil' }).first().getAttribute('value');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('select[name="periode"]').selectOption(ganjilArchiveOpt),
            ]);

            if ((await e2e.page.locator('select[name="tingkat"]').inputValue()) !== 'VII') {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('select[name="tingkat"]').selectOption('VII'),
                ]);
            }
            const viiAArchiveOpt = await e2e.page.locator('select[name="kelas"] option', { hasText: 'VII-A' }).getAttribute('value');
            if ((await e2e.page.locator('select[name="kelas"]').inputValue()) !== viiAArchiveOpt) {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('select[name="kelas"]').selectOption(viiAArchiveOpt),
                ]);
            }

            await e2e.page.locator('input[name="q"]').fill('Ahmad');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Cari")').click(),
            ]);

            const arsipRow = e2e.page.locator('tr', { hasText: state.students.ahmad.name }).first();
            await e2e.openPrintTabAndVerify(
                () => arsipRow.locator('a:has-text("Rapor")').click(),
                [state.students.ahmad.name, state.school.address],
            );
            await e2e.downloadAndVerify(() => e2e.page.getByRole('link', { name: 'Legger Excel', exact: true }).click(), '.xlsx');
        });
    });
}
