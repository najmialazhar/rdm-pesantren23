import fs from 'node:fs';
import path from 'node:path';
import { expect } from '@playwright/test';
import {
    authDir,
    assertToast,
    assertValidationError,
    confirmDialogAccept,
    downloadAndVerify,
    ensureAdminSession,
    expectForbidden,
    loginUi,
    logoutUi,
    openDropdownAndClick,
    openPrintTabAndVerify,
    qaArtifactsDir,
    resetToBlankDb,
    restoreDbSnapshot,
    saveDbSnapshot,
    selectExactOption,
    selectOptionContaining,
    snapshotPath,
    writeInvalidTextFile,
    writeTestCsv,
    writeTestPng,
} from './qaContext.mjs';

/**
 * Jalankan aktivasi awal (/setup) & profil lembaga murni lewat UI untuk jenjang tertentu.
 */
export async function setupSchoolViaUi(page, scenario) {
    resetToBlankDb();
    await page.context().clearCookies();

    const logoPng = writeTestPng(path.join(qaArtifactsDir, `logo-${scenario.slug}.png`));
    await page.goto('/setup', { waitUntil: 'networkidle' });
    await page.locator('input[name="name"]').fill(scenario.schoolName);
    await page.locator('select[name="school_type"]').selectOption(scenario.slug);
    await page.locator('input[name="npsn"]').fill(`20200${scenario.num}01`);
    await page.locator('input[name="address"]').fill(`Jl. Pendidikan Raya No. ${scenario.num}, Bandung`);
    await page.locator('input[name="app_logo_file"]').setInputFiles(logoPng);
    await page.locator('input[name="admin_name"]').fill(scenario.proktor.name);
    await page.locator('input[name="admin_email"]').fill(scenario.proktor.email);
    await page.locator('input[name="admin_password"]').fill(scenario.proktor.pass);
    await page.locator('input[name="admin_password_confirmation"]').fill(scenario.proktor.pass);

    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.locator('button[type="submit"]').click(),
    ]);
    await expect(page).toHaveURL(/\/beranda/);

    await page.goto('/lembaga/profil', { waitUntil: 'networkidle' });
    await page.locator('input[name="mudir"]').fill(`Drs. Pimpinan ${scenario.schoolName}`);
    await page.locator('input[name="mudir_nip"]').fill(`19750101200501100${scenario.num}`);
    await page.locator('input[name="default_user_password"]').fill(scenario.defaultUserPass);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.locator('button[type="submit"]:has-text("Simpan Profil")').click(),
    ]);
}

export async function createAcademicYearsViaUi(page, academic) {
    await page.goto('/akademik?tab=tahun-pelajaran', { waitUntil: 'networkidle' });
    const modalTa = page.locator('#modal-tambah-ta');

    // 1. Buat & aktifkan activeYear (2025/2026) lebih dulu agar tidak tergeser fallback latest('id')
    if ((await page.locator('tr', { hasText: academic.activeYear }).count()) === 0) {
        await page.locator('button:has-text("Tambah Tahun Pelajaran")').click();
        await modalTa.waitFor({ state: 'visible' });
        await modalTa.locator('input[name="academic_year"]').fill(academic.activeYear);
        await modalTa.locator('select[name="semester"]').selectOption(academic.initialSemester);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalTa.locator('button[type="submit"]:has-text("Simpan ke Master")').click(),
        ]);
    }

    const rowActive = page.locator('tr', { hasText: academic.activeYear }).first();
    if ((await rowActive.locator('button[type="submit"]:has-text("Aktifkan")').count()) > 0) {
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            rowActive.locator('button[type="submit"]:has-text("Aktifkan")').click(),
        ]);
    }

    // 2. Baru daftarkan nextYear (2026/2027) untuk persiapan transisi TA
    await page.goto('/akademik?tab=tahun-pelajaran', { waitUntil: 'networkidle' });
    if ((await page.locator('tr', { hasText: academic.nextYear }).count()) === 0) {
        await page.locator('button:has-text("Tambah Tahun Pelajaran")').click();
        await modalTa.waitFor({ state: 'visible' });
        await modalTa.locator('input[name="academic_year"]').fill(academic.nextYear);
        await modalTa.locator('select[name="semester"]').selectOption(academic.initialSemester);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalTa.locator('button[type="submit"]:has-text("Simpan ke Master")').click(),
        ]);
    }

    await page.goto('/akademik', { waitUntil: 'networkidle' });
    const formAktif = page.locator('form[action*="aktifkan-pilihan"]');
    await formAktif.locator('select[name="academic_year"]').selectOption(academic.activeYear);
    await formAktif.locator('select[name="semester"]').selectOption(academic.activeSemester);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        formAktif.locator('button[type="submit"]:has-text("Simpan Pengaturan")').click(),
    ]);
}

export async function seedUsersAndRolesViaUi(page, scenario) {
    await page.goto('/pengguna', { waitUntil: 'networkidle' });
    const modalUser = page.locator('#modal-tambah-pengguna');

    for (const u of [scenario.teachers.utama, scenario.teachers.proktorGuru, scenario.teachers.ekskulOnly]) {
        await page.locator('button:has-text("Tambah Pengguna")').click();
        await modalUser.waitFor({ state: 'visible' });
        await modalUser.locator('input[name="name"]').fill(u.name);
        await modalUser.locator('input[name="email"]').fill(u.email);
        await modalUser.locator('input[name="nuptk"]').fill(u.nuptk);
        await modalUser.locator('input[name="nik"]').fill(u.nik);
        await modalUser.locator('input[name="password"]').fill(u.pass);
        await modalUser.locator('input[name="password_confirmation"]').fill(u.pass);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalUser.locator('button[type="submit"]:has-text("Simpan Akun")').click(),
        ]);
    }

    await page.goto('/administrasi/peran', { waitUntil: 'networkidle' });
    const headers = await page.locator('table').first().locator('thead th').allInnerTexts();
    const proktorCol = headers.findIndex((h) => h.includes('Proktor'));
    const prokRow = page.locator('tr', { hasText: scenario.teachers.proktorGuru.name }).first();
    await prokRow.locator('td').nth(proktorCol).locator('input[type="checkbox"]').check();
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.locator('button[type="submit"]:has-text("Simpan Pengaturan Admin & Peran")').click(),
    ]);
}

export async function seedSubjectsRoomsAndTeachersViaUi(page, scenario, subjectGroups) {
    const entryGrade = scenario.grades[0];
    const gradGrade = scenario.grades[scenario.grades.length - 1];
    const entryRoom = `${entryGrade} A`;
    const gradRoom = `${gradGrade} A`;
    const mainRooms = scenario.grades.map((g) => `${g} A`);

    await page.goto('/lembaga/mapel?tab=kelompok', { waitUntil: 'networkidle' });
    const modalGrp = page.locator('#modal-tambah-kelompok');
    for (const [idx, grpName] of subjectGroups.entries()) {
        await page.locator('button:has-text("Tambah Kelompok")').click();
        await modalGrp.waitFor({ state: 'visible' });
        await modalGrp.locator('input[name="name"]').fill(grpName);
        await modalGrp.locator('input[name="sort_order"]').fill(String(idx + 1));
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalGrp.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
    }

    await page.goto('/lembaga/mapel', { waitUntil: 'networkidle' });
    const modalSub = page.locator('#modal-tambah-mapel');
    await page.locator('button:has-text("Tambah Mata Pelajaran")').click();
    await modalSub.waitFor({ state: 'visible' });
    await modalSub.locator('input[name="code"]').fill(scenario.manualSubject.code);
    await selectOptionContaining(modalSub.locator('select[name="subject_group_id"]'), 'Kelompok Umum');
    await modalSub.locator('input[name="name"]').fill(scenario.manualSubject.name);
    await modalSub.locator(`input[name="kkm_by_level[${entryGrade}]"]`).fill(scenario.manualSubject.kkm);
    await modalSub.locator('button:has-text("Samakan KKM")').click();
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        modalSub.locator('button[type="submit"]:has-text("Simpan")').click(),
    ]);

    await page.goto('/lembaga/kelas', { waitUntil: 'networkidle' });
    const modalKls = page.locator('#modal-tambah-kelas');
    for (const room of scenario.createRooms.filter((r) => !r.name.endsWith('Z'))) {
        await page.locator('button:has-text("Tambah Rombel")').click();
        await modalKls.waitFor({ state: 'visible' });
        await modalKls.locator('select[name="grade_level"]').selectOption(room.grade);
        await modalKls.locator('input[name="name"]').fill(room.name);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            modalKls.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
    }

    const entryRow = page.locator('tr', { hasText: entryRoom }).first();
    await selectOptionContaining(entryRow.locator('select[name^="homerooms["]'), scenario.teachers.utama.name);
    const gradRow = page.locator('tr', { hasText: gradRoom }).first();
    await selectOptionContaining(gradRow.locator('select[name^="homerooms["]'), scenario.teachers.proktorGuru.name);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.locator('button[type="submit"]:has-text("Simpan Pengaturan Rombel")').click(),
    ]);

    await page.goto('/guru/mengajar', { waitUntil: 'networkidle' });
    for (const roomName of mainRooms) {
        const selectKelas = page.locator('select[name="kelas"]');
        const optVal = await selectKelas.locator('option').evaluateAll((opts, target) => {
            const m = opts.find((o) => {
                const txt = (o.textContent || '').trim();
                return txt === target || txt.startsWith(`${target} `) || txt.startsWith(`${target}(`);
            });
            return m ? m.value : '';
        }, roomName);
        if ((await selectKelas.inputValue()) !== optVal) {
            await Promise.all([
                page.waitForNavigation({ waitUntil: 'networkidle' }),
                selectKelas.selectOption(optVal),
            ]);
        }
        const subRow = page.locator('tr', { hasText: scenario.manualSubject.name }).first();
        await selectOptionContaining(subRow.locator('select[name^="teachers["]'), scenario.teachers.utama.name);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Simpan Pengampu")').click(),
        ]);
    }
}

export async function seedStudentsAndEkskulViaUi(page, scenario) {
    await page.goto('/santri', { waitUntil: 'networkidle' });
    await page.getByRole('button', { name: 'Import Excel', exact: true }).click();
    const modalImp = page.locator('#modal-import-santri');
    await modalImp.waitFor({ state: 'visible' });
    const stCsv = writeTestCsv(
        path.join(qaArtifactsDir, `seed-students-${scenario.slug}.csv`),
        [
            'NIS', 'NISN', 'Nama Lengkap Santri', 'L/P', 'Rombel', 'Tempat Lahir',
            'Tanggal Lahir', 'Agama', 'Status Keluarga', 'Anak Ke', 'Telpon Santri', 'Alamat Santri',
            'Sekolah Asal', 'Tanggal Diterima', 'Terima di Kelas',
        ],
        scenario.bulkStudents,
    );
    await modalImp.locator('input[name="excel_file"]').setInputFiles(stCsv);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        modalImp.locator('form[method="POST"] button[type="submit"]').click(),
    ]);

    await page.goto('/rapor/ekstrakurikuler', { waitUntil: 'networkidle' });
    await page.locator('button:has-text("Tambah Ekstrakurikuler")').click();
    const modalEk = page.locator('#modal-tambah-ekskul');
    await modalEk.waitFor({ state: 'visible' });
    await modalEk.locator('input[name="name"]').fill(scenario.ekskulName);
    await selectOptionContaining(modalEk.locator('select[name="coordinator_id"]'), scenario.teachers.ekskulOnly.name);
    await modalEk.locator('input[name="schedule"]').fill('Sabtu, 15.00 WIB');
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        modalEk.locator('form[method="POST"] button[type="submit"]').click(),
    ]);
}

/**
 * Pastikan workspace lengkap jenjang SD (guru, TA, mapel, rombel, pengampu, siswa, ekskul)
 * tersedia via aliran UI asli; gunakan snapshot UI agar run per-file di IDE super cepat.
 */
export async function ensureSdWorkspaceReady(page, data, { withGrades = false } = {}) {
    const snapName = withGrades ? 'sd-graded' : 'sd-ready';
    if (fs.existsSync(snapshotPath(snapName))) {
        restoreDbSnapshot(snapName);
        await ensureAdminSession(page, data.scenarios.sd.proktor);
        return;
    }

    const sd = data.scenarios.sd;
    if (!fs.existsSync(snapshotPath('sd-ready'))) {
        restoreDbSnapshot('sd-base');
        await page.context().clearCookies();
        await loginUi(page, sd.proktor.email, sd.proktor.pass);
        await createAcademicYearsViaUi(page, data.academic);
        await seedUsersAndRolesViaUi(page, sd);
        await seedSubjectsRoomsAndTeachersViaUi(page, sd, data.subjectGroups);
        await seedStudentsAndEkskulViaUi(page, sd);
        saveDbSnapshot('sd-ready');
    } else {
        restoreDbSnapshot('sd-ready');
    }

    if (withGrades) {
        await gradeSdViaUi(page, data);
        saveDbSnapshot('sd-graded');
    }
}

export async function gradeSdViaUi(page, data) {
    const sd = data.scenarios.sd;
    const g = data.grading;
    const sampleEntry = sd.bulkStudents[0];
    const sampleGrad = sd.bulkStudents.find((r) => r[4] === `${sd.grades[sd.grades.length - 1]} A`) || sd.bulkStudents[sd.bulkStudents.length - 1];

    // Isi nilai ekskul lewat Pembina Ekskul
    await page.context().clearCookies();
    await loginUi(page, sd.teachers.ekskulOnly.nuptk, sd.teachers.ekskulOnly.pass);
    await page.goto('/tugas-tambahan/ekstrakurikuler', { waitUntil: 'networkidle' });
    await page.locator('button:has-text("Tambah Peserta")').click();
    const modalPeserta = page.locator('#modal-tambah-peserta-ekskul');
    await modalPeserta.waitFor({ state: 'visible' });
    await modalPeserta.locator('tr', { hasText: sampleEntry[2] }).locator('input[type="checkbox"]').check();
    await modalPeserta.locator('tr', { hasText: sampleGrad[2] }).locator('input[type="checkbox"]').check();
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        modalPeserta.locator('button[type="submit"]:has-text("Daftarkan")').click(),
    ]);
    const rowEntry = page.locator('tr', { hasText: sampleEntry[2] }).first();
    await rowEntry.locator('input[name$="[score]"]').fill(g.ekskulScoreEntry);
    await rowEntry.locator('select[name$="[predicate]"]').selectOption(g.ekskulPredicate);
    await rowEntry.locator('input[name$="[note]"]').fill('Aktif dan berprestasi di kegiatan ekskul');
    const rowGrad = page.locator('tr', { hasText: sampleGrad[2] }).first();
    await rowGrad.locator('input[name$="[score]"]').fill(g.ekskulScoreGrad);
    await rowGrad.locator('select[name$="[predicate]"]').selectOption(g.ekskulPredicate);
    await rowGrad.locator('input[name$="[note]"]').fill('Teladan bagi adik kelas');
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.locator('button[type="submit"]:has-text("Simpan Nilai Ekskul")').click(),
    ]);

    // Isi bobot, sumatif, SAS & kunci nilai untuk semua tingkat I A..VI A oleh Guru Utama
    await page.context().clearCookies();
    await loginUi(page, sd.teachers.utama.email, sd.teachers.utama.pass);
    for (const grade of sd.grades) {
        const roomName = `${grade} A`;
        await page.goto(`/penilaian/bobot?mapel=${sd.manualSubject.code}&kelas=${encodeURIComponent(roomName)}`, { waitUntil: 'networkidle' });
        await page.locator('input[name="weekly_hours"]').fill(g.weeklyHours);
        await page.locator('input[name="weight_nh"]').fill(g.weightNh);
        await page.locator('input[name="weight_pts"]').fill(g.weightPts);
        await page.locator('input[name="weight_pas"]').fill(g.weightPas);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Simpan")').click(),
        ]);

        await page.goto(`/penilaian/sumatif?mapel=${sd.manualSubject.code}&kelas=${encodeURIComponent(roomName)}`, { waitUntil: 'networkidle' });
        await page.locator('button[data-sumatif-open-create]').click();
        const mSum = page.locator('#modal-tambah-nh');
        await mSum.waitFor({ state: 'visible' });
        await mSum.locator('input[name="tp_number"]').fill('1');
        await mSum.locator('textarea[name="material_summary"]').fill(`Materi Inti ${roomName}`);
        await mSum.locator('input[data-sumatif-bulk]').fill(g.sumatifScorePrimary);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            mSum.locator('form[method="POST"] button[type="submit"]').click(),
        ]);

        await page.goto(`/penilaian/sas?mapel=${sd.manualSubject.code}&kelas=${encodeURIComponent(roomName)}`, { waitUntil: 'networkidle' });
        const ptsInputs = page.locator('input[name^="pts["]');
        const pasInputs = page.locator('input[name^="pas["]');
        const sasCount = await ptsInputs.count();
        for (let i = 0; i < sasCount; i += 1) {
            await ptsInputs.nth(i).fill(g.ptsPrimary);
            await pasInputs.nth(i).fill(g.pasPrimary);
        }
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[name="action"][value="save"]').last().click(),
        ]);

        await page.goto(`/penilaian?mapel=${sd.manualSubject.code}&kelas=${encodeURIComponent(roomName)}`, { waitUntil: 'networkidle' });
        await page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
        const mKirim = page.locator('#modal-kirim-nilai');
        await mKirim.waitFor({ state: 'visible' });
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            mKirim.locator('form[method="POST"] button[type="submit"]').click(),
        ]);
    }
}

export {
    authDir,
    assertToast,
    assertValidationError,
    confirmDialogAccept,
    downloadAndVerify,
    expectForbidden,
    loginUi,
    logoutUi,
    openDropdownAndClick,
    openPrintTabAndVerify,
    qaArtifactsDir,
    resetToBlankDb,
    restoreDbSnapshot,
    saveDbSnapshot,
    selectExactOption,
    selectOptionContaining,
    writeInvalidTextFile,
    writeTestCsv,
    writeTestPng,
};
