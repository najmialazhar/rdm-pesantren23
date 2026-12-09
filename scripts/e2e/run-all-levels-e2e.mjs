import { execFileSync, spawn } from 'node:child_process';
import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright-core';
import { E2ERunnerContext, resolveLogoFile, writeInvalidTextFile, writeTestCsv } from './lib/helpers.mjs';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const repoRoot = path.resolve(__dirname, '../..');
const DEFAULT_REAL_LOGO_PATH = 'D:\\Logo PPI 23.png';

function parseArgs(argv) {
    const opts = {
        headless: false,
        slowMo: 220,
        watchPauseMs: 700,
        port: 8018,
        browser: 'auto',
        noHud: false,
        keepFiles: false,
        only: null,
        logo: null,
    };

    for (const arg of argv) {
        if (arg === '--headless') opts.headless = true;
        else if (arg === '--fast') {
            opts.slowMo = 10;
            opts.watchPauseMs = 0;
        } else if (arg === '--santai') {
            opts.slowMo = 450;
            opts.watchPauseMs = 1200;
        } else if (arg === '--no-hud') opts.noHud = true;
        else if (arg === '--keep-files') opts.keepFiles = true;
        else if (arg.startsWith('--slow=')) opts.slowMo = Math.max(0, Number(arg.slice(7)) || 0);
        else if (arg.startsWith('--pause=')) opts.watchPauseMs = Math.max(0, Number(arg.slice(8)) || 0);
        else if (arg.startsWith('--port=')) opts.port = Number(arg.slice(7)) || 8018;
        else if (arg.startsWith('--browser=')) opts.browser = String(arg.slice(10)).trim();
        else if (arg.startsWith('--logo=')) opts.logo = String(arg.slice(7)).replace(/^["']|["']$/g, '').trim();
        else if (arg.startsWith('--only=')) {
            opts.only = arg
                .slice(7)
                .split(',')
                .map((n) => Number(n.trim()))
                .filter(Boolean);
        }
    }

    if (opts.headless && !argv.some((a) => a.startsWith('--slow='))) {
        opts.slowMo = 0;
        opts.watchPauseMs = 0;
    }

    return opts;
}

function snapshotFiles(dirs) {
    const files = new Set();
    for (const dir of dirs) {
        if (!fs.existsSync(dir)) continue;
        for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
            if (entry.isFile()) files.add(path.join(dir, entry.name));
        }
    }
    return files;
}

function cleanupNewFiles(dirs, initialSnapshot) {
    for (const dir of dirs) {
        if (!fs.existsSync(dir)) continue;
        for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
            if (!entry.isFile()) continue;
            const fullPath = path.join(dir, entry.name);
            if (!initialSnapshot.has(fullPath)) fs.rmSync(fullPath, { force: true });
        }
    }
}

function waitForHttpReady(url, timeoutMs = 25000) {
    const start = Date.now();
    return new Promise((resolve, reject) => {
        const probe = () => {
            const req = http.get(url, (res) => {
                res.resume();
                resolve();
            });
            req.on('error', () => {
                if (Date.now() - start > timeoutMs) {
                    reject(new Error(`Server Laravel tidak siap di ${url} dalam ${timeoutMs}ms.`));
                } else {
                    setTimeout(probe, 300);
                }
            });
        };
        probe();
    });
}

async function launchBrowser(opts) {
    const commonArgs = {
        headless: opts.headless,
        slowMo: opts.slowMo,
        args: opts.headless ? [] : ['--window-size=1366,850'],
    };

    const attempts =
        opts.browser === 'auto'
            ? [{ ...commonArgs, channel: 'chrome' }, { ...commonArgs, channel: 'msedge' }, commonArgs]
            : opts.browser === 'chromium'
              ? [commonArgs]
              : [{ ...commonArgs, channel: opts.browser }];

    let lastErr;
    for (const launchOpts of attempts) {
        try {
            return await chromium.launch(launchOpts);
        } catch (err) {
            lastErr = err;
        }
    }
    throw new Error(`Gagal membuka browser Playwright (${opts.browser}): ${lastErr?.message}`);
}

async function selectExactOption(selectLocator, exactLabel) {
    const val = await selectLocator.locator('option').evaluateAll((opts, target) => {
        const match = opts.find((o) => (o.textContent || '').trim() === target);
        return match ? match.value : '';
    }, exactLabel);
    if (!val) {
        const available = await selectLocator.locator('option').allInnerTexts();
        throw new Error(`Opsi "${exactLabel}" tidak ditemukan. Tersedia: [${available.map((t) => t.trim()).join(' | ')}]`);
    }
    await selectLocator.selectOption(val);
    return val;
}

async function selectOptionContaining(selectLocator, snippet) {
    const val = await selectLocator.locator('option').evaluateAll((opts, target) => {
        const match = opts.find((o) => (o.textContent || '').includes(target));
        return match ? match.value : '';
    }, snippet);
    if (!val) {
        const available = await selectLocator.locator('option').allInnerTexts();
        throw new Error(`Opsi mengandung "${snippet}" tidak ditemukan. Tersedia: [${available.map((t) => t.trim()).join(' | ')}]`);
    }
    await selectLocator.selectOption(val);
    return val;
}

function assertEqual(actual, expected, label) {
    if (actual !== expected) {
        throw new Error(`Mismatch pada ${label}: expected "${expected}", actual "${actual}"`);
    }
}

const SCENARIOS = [
    {
        num: 1,
        slug: 'sd',
        incompatibleSlug: 'mts',
        title: 'Jenjang 1/3: SD / MI (Kelas I–VI Penuh)',
        schoolName: 'SD Negeri Harapan 01',
        expectedInstitutionLabel: 'Sekolah',
        expectedStudentLabel: 'Siswa',
        expectedHeadmasterLabel: 'Kepala Sekolah',
        expectedPhase: 'C',
        proktor: { name: 'Operator SD Utama', email: 'operator.sd@contoh.test', pass: 'OperatorSD#2026' },
        defaultUserPass: 'SekolahDasar#2026',
        teachers: {
            utama: { name: 'Ibu Sari Guru SD', email: 'sari.sd@contoh.test', nuptk: '7100000101', nik: '3201000000000101', pass: 'SariSD#2026' },
            proktorGuru: { name: 'Pak Budi Guru Proktor', email: 'budi.sd@contoh.test', nuptk: '7100000102', nik: '3201000000000102', pass: 'BudiSD#2026' },
            ekskulOnly: { name: 'Kak Riko Pembina Ekskul', email: 'riko.sd@contoh.test', nuptk: '7100000103', nik: '3201000000000103', pass: 'RikoSD#2026' },
        },
        bulkTeachers: [
            ['Bu Ani Import SD', 'ani.sd@contoh.test', '7100000201', '3201000000000201', 'YA'],
            ['Pak Dedi Import SD', 'dedi.sd@contoh.test', '7100000202', '3201000000000202', 'YA'],
            ['Bu Lina Import SD', 'lina.sd@contoh.test', '7100000203', '3201000000000203', 'YA'],
        ],
        grades: ['I', 'II', 'III', 'IV', 'V', 'VI'],
        createRooms: [
            { grade: 'VI', name: 'VI A' },
            { grade: 'IV', name: 'IV A' },
            { grade: 'II', name: 'II A' },
            { grade: 'V', name: 'V A' },
            { grade: 'III', name: 'III A' },
            { grade: 'I', name: 'I B' },
            { grade: 'I', name: 'I A' },
            { grade: 'VI', name: 'VI Z' },
        ],
        dummyRoomEdit: { from: 'VI Z', to: 'VI TEMP' },
        expectedRoomOrder: ['I A', 'I B', 'II A', 'III A', 'IV A', 'V A', 'VI A'],
        manualSubject: { code: 'MTK', name: 'Matematika', kkm: '72' },
        importSubjects: [
            ['BIN', 'Bahasa Indonesia', 'Kelompok Umum', 'SEMUA', '75'],
            ['IPA', 'IPAS', 'Kelompok Umum', 'III, IV, V, VI', '74'],
        ],
        manualStudent: { nis: '11001', nisn: '0011001001', name: 'Adi Siswa Manual', gender: 'L', room: 'I A', acceptedGrade: 'I' },
        transferStudent: { nis: '11002', nisn: '0011001002', name: 'Citra Siswa Pindah', gender: 'P', fromRoom: 'I A', toRoom: 'I B' },
        mutationStudent: { nis: '11003', nisn: '0011001003', name: 'Doni Siswa Mutasi', gender: 'L', room: 'II A' },
        bulkStudents: [
            ['11101', '0011100101', 'Siswa Kelas 1A Satu', 'L', 'I A', 'Bandung', '2019-01-10', 'Islam', 'Anak Kandung', '1', '08111', 'Jl. 1', 'TK A', '2025-07-01', 'I'],
            ['11102', '0011100102', 'Siswa Kelas 1A Dua', 'P', 'I A', 'Bandung', '2019-02-11', 'Islam', 'Anak Kandung', '2', '08112', 'Jl. 1', 'TK A', '2025-07-01', 'I'],
            ['11201', '0011100201', 'Siswa Kelas 2A Satu', 'L', 'II A', 'Bandung', '2018-03-12', 'Islam', 'Anak Kandung', '1', '08121', 'Jl. 2', 'SD A', '2024-07-01', 'I'],
            ['11301', '0011100301', 'Siswa Kelas 3A Satu', 'P', 'III A', 'Bandung', '2017-04-13', 'Islam', 'Anak Kandung', '1', '08131', 'Jl. 3', 'SD A', '2023-07-01', 'I'],
            ['11401', '0011100401', 'Siswa Kelas 4A Satu', 'L', 'IV A', 'Bandung', '2016-05-14', 'Islam', 'Anak Kandung', '1', '08141', 'Jl. 4', 'SD A', '2022-07-01', 'I'],
            ['11501', '0011100501', 'Siswa Kelas 5A Satu', 'P', 'V A', 'Bandung', '2015-06-15', 'Islam', 'Anak Kandung', '1', '08151', 'Jl. 5', 'SD A', '2021-07-01', 'I'],
            ['11601', '0011100601', 'Siswa Kelas 6A Lulus', 'P', 'VI A', 'Bandung', '2014-07-16', 'Islam', 'Anak Kandung', '1', '08161', 'Jl. 6', 'SD A', '2020-07-01', 'I'],
            ['11602', '0011100602', 'Siswa Kelas 6A Dua', 'L', 'VI A', 'Bandung', '2014-08-17', 'Islam', 'Anak Kandung', '2', '08162', 'Jl. 6', 'SD A', '2020-07-01', 'I'],
        ],
        ekskulName: 'Pramuka Siaga',
        retainedStudentName: 'Siswa Kelas 1A Dua',
        promotionChecks: [
            { name: 'Siswa Kelas 1A Satu', expectedRoom: 'II A' },
            { name: 'Siswa Kelas 1A Dua', expectedRoom: 'I A' },
            { name: 'Siswa Kelas 2A Satu', expectedRoom: 'III A' },
            { name: 'Siswa Kelas 3A Satu', expectedRoom: 'IV A' },
            { name: 'Siswa Kelas 4A Satu', expectedRoom: 'V A' },
            { name: 'Siswa Kelas 5A Satu', expectedRoom: 'VI A' },
        ],
        graduatedStudentName: 'Siswa Kelas 6A Lulus',
        previewExpectations: ['Naik ke II', 'Naik ke III', 'Naik ke IV', 'Naik ke V', 'Naik ke VI', 'Lulus ke Alumni'],
    },
    {
        num: 2,
        slug: 'mts',
        incompatibleSlug: 'sd',
        title: 'Jenjang 2/3: SMP / MTs (Kelas VII–IX Penuh)',
        schoolName: 'MTs Harapan Bangsa',
        expectedInstitutionLabel: 'Madrasah',
        expectedStudentLabel: 'Santri',
        expectedHeadmasterLabel: 'Kepala Madrasah',
        expectedPhase: 'D',
        proktor: { name: 'Operator MTs Utama', email: 'operator.mts@contoh.test', pass: 'OperatorMTs#2026' },
        defaultUserPass: 'MadrasahMTs#2026',
        teachers: {
            utama: { name: 'Ustadz Zaki Guru MTs', email: 'zaki.mts@contoh.test', nuptk: '7200000101', nik: '3202000000000101', pass: 'ZakiMTs#2026' },
            proktorGuru: { name: 'Ustadz Fikri Guru Proktor', email: 'fikri.mts@contoh.test', nuptk: '7200000102', nik: '3202000000000102', pass: 'FikriMTs#2026' },
            ekskulOnly: { name: 'Ustadz Iqbal Ekskul', email: 'iqbal.mts@contoh.test', nuptk: '7200000103', nik: '3202000000000103', pass: 'IqbalMTs#2026' },
        },
        bulkTeachers: [
            ['Ustadzah Aminah Import MTs', 'aminah.mts@contoh.test', '7200000201', '3202000000000201', 'YA'],
            ['Ustadz Hasan Import MTs', 'hasan.mts@contoh.test', '7200000202', '3202000000000202', 'YA'],
        ],
        grades: ['VII', 'VIII', 'IX'],
        createRooms: [
            { grade: 'IX', name: 'IX A' },
            { grade: 'VII', name: 'VII B' },
            { grade: 'VIII', name: 'VIII A' },
            { grade: 'VII', name: 'VII A' },
            { grade: 'IX', name: 'IX Z' },
        ],
        dummyRoomEdit: { from: 'IX Z', to: 'IX TEMP' },
        expectedRoomOrder: ['VII A', 'VII B', 'VIII A', 'IX A'],
        manualSubject: { code: 'FQH', name: 'Fiqih', kkm: '75' },
        importSubjects: [
            ['MTK', 'Matematika', 'Kelompok Umum', 'SEMUA', '72'],
            ['ARB', 'Bahasa Arab', 'Kelompok Agama', 'VII, VIII, IX', '74'],
        ],
        manualStudent: { nis: '21001', nisn: '0021001001', name: 'Ahmad Santri Manual', gender: 'L', room: 'VII A', acceptedGrade: 'VII' },
        transferStudent: { nis: '21002', nisn: '0021001002', name: 'Salma Santri Pindah', gender: 'P', fromRoom: 'VII A', toRoom: 'VII B' },
        mutationStudent: { nis: '21003', nisn: '0021001003', name: 'Rafi Santri Mutasi', gender: 'L', room: 'VIII A' },
        bulkStudents: [
            ['21701', '0021700101', 'Santri Kelas 7A Satu', 'L', 'VII A', 'Garut', '2013-01-10', 'Islam', 'Anak Kandung', '1', '08271', 'Jl. 7', 'SD A', '2025-07-01', 'VII'],
            ['21702', '0021700102', 'Santri Kelas 7A Dua', 'P', 'VII A', 'Garut', '2013-02-11', 'Islam', 'Anak Kandung', '2', '08272', 'Jl. 7', 'SD A', '2025-07-01', 'VII'],
            ['21801', '0021800201', 'Santri Kelas 8A Satu', 'L', 'VIII A', 'Garut', '2012-03-12', 'Islam', 'Anak Kandung', '1', '08281', 'Jl. 8', 'SD A', '2024-07-01', 'VII'],
            ['21901', '0021900301', 'Santri Kelas 9A Lulus', 'P', 'IX A', 'Garut', '2011-04-13', 'Islam', 'Anak Kandung', '1', '08291', 'Jl. 9', 'SD A', '2023-07-01', 'VII'],
            ['21902', '0021900302', 'Santri Kelas 9A Dua', 'L', 'IX A', 'Garut', '2011-05-14', 'Islam', 'Anak Kandung', '2', '08292', 'Jl. 9', 'SD A', '2023-07-01', 'VII'],
        ],
        ekskulName: 'Hadroh Pesantren',
        retainedStudentName: 'Santri Kelas 7A Dua',
        promotionChecks: [
            { name: 'Santri Kelas 7A Satu', expectedRoom: 'VIII A' },
            { name: 'Santri Kelas 7A Dua', expectedRoom: 'VII A' },
            { name: 'Santri Kelas 8A Satu', expectedRoom: 'IX A' },
        ],
        graduatedStudentName: 'Santri Kelas 9A Lulus',
        previewExpectations: ['Naik ke VIII', 'Naik ke IX', 'Lulus ke Alumni'],
    },
    {
        num: 3,
        slug: 'sma',
        incompatibleSlug: 'sd',
        title: 'Jenjang 3/3: SMA / MA / SMK (Kelas X–XII Penuh)',
        schoolName: 'SMA Nusantara 01',
        expectedInstitutionLabel: 'Sekolah',
        expectedStudentLabel: 'Siswa',
        expectedHeadmasterLabel: 'Kepala Sekolah',
        expectedPhase: 'F',
        proktor: { name: 'Operator SMA Utama', email: 'operator.sma@contoh.test', pass: 'OperatorSMA#2026' },
        defaultUserPass: 'SekolahMenengah#2026',
        teachers: {
            utama: { name: 'Pak Hendra Guru SMA', email: 'hendra.sma@contoh.test', nuptk: '7300000101', nik: '3203000000000101', pass: 'HendraSMA#2026' },
            proktorGuru: { name: 'Bu Maya Guru Proktor', email: 'maya.sma@contoh.test', nuptk: '7300000102', nik: '3203000000000102', pass: 'MayaSMA#2026' },
            ekskulOnly: { name: 'Pak Yoga Pembina Ekskul', email: 'yoga.sma@contoh.test', nuptk: '7300000103', nik: '3203000000000103', pass: 'YogaSMA#2026' },
        },
        bulkTeachers: [
            ['Bu Reni Import SMA', 'reni.sma@contoh.test', '7300000201', '3203000000000201', 'YA'],
            ['Pak Taufik Import SMA', 'taufik.sma@contoh.test', '7300000202', '3203000000000202', 'YA'],
        ],
        grades: ['X', 'XI', 'XII'],
        createRooms: [
            { grade: 'XII', name: 'XII A' },
            { grade: 'X', name: 'X B' },
            { grade: 'XI', name: 'XI A' },
            { grade: 'X', name: 'X A' },
            { grade: 'XII', name: 'XII Z' },
        ],
        dummyRoomEdit: { from: 'XII Z', to: 'XII TEMP' },
        expectedRoomOrder: ['X A', 'X B', 'XI A', 'XII A'],
        manualSubject: { code: 'FIS', name: 'Fisika', kkm: '76' },
        importSubjects: [
            ['BIN', 'Bahasa Indonesia', 'Kelompok Umum', 'SEMUA', '75'],
            ['KIM', 'Kimia', 'Kelompok MIPA', 'X, XI, XII', '75'],
        ],
        manualStudent: { nis: '31001', nisn: '0031001001', name: 'Dimas Siswa Manual', gender: 'L', room: 'X A', acceptedGrade: 'X' },
        transferStudent: { nis: '31002', nisn: '0031001002', name: 'Nadia Siswa Pindah', gender: 'P', fromRoom: 'X A', toRoom: 'X B' },
        mutationStudent: { nis: '31003', nisn: '0031001003', name: 'Raka Siswa Mutasi', gender: 'L', room: 'XI A' },
        bulkStudents: [
            ['31101', '0031100101', 'Siswa Kelas 10A Satu', 'L', 'X A', 'Bekasi', '2010-01-10', 'Islam', 'Anak Kandung', '1', '08311', 'Jl. 10', 'SMP A', '2025-07-01', 'X'],
            ['31102', '0031100102', 'Siswa Kelas 10A Dua', 'P', 'X A', 'Bekasi', '2010-02-11', 'Islam', 'Anak Kandung', '2', '08312', 'Jl. 10', 'SMP A', '2025-07-01', 'X'],
            ['31111', '0031110201', 'Siswa Kelas 11A Satu', 'L', 'XI A', 'Bekasi', '2009-03-12', 'Islam', 'Anak Kandung', '1', '08321', 'Jl. 11', 'SMP A', '2024-07-01', 'X'],
            ['31121', '0031120301', 'Siswa Kelas 12A Lulus', 'P', 'XII A', 'Bekasi', '2008-04-13', 'Islam', 'Anak Kandung', '1', '08331', 'Jl. 12', 'SMP A', '2023-07-01', 'X'],
            ['31122', '0031120302', 'Siswa Kelas 12A Dua', 'L', 'XII A', 'Bekasi', '2008-05-14', 'Islam', 'Anak Kandung', '2', '08332', 'Jl. 12', 'SMP A', '2023-07-01', 'X'],
        ],
        ekskulName: 'KIR Karya Ilmiah',
        retainedStudentName: 'Siswa Kelas 10A Dua',
        promotionChecks: [
            { name: 'Siswa Kelas 10A Satu', expectedRoom: 'XI A' },
            { name: 'Siswa Kelas 10A Dua', expectedRoom: 'X A' },
            { name: 'Siswa Kelas 11A Satu', expectedRoom: 'XII A' },
        ],
        graduatedStudentName: 'Siswa Kelas 12A Lulus',
        previewExpectations: ['Naik ke XI', 'Naik ke XII', 'Lulus ke Alumni'],
    },
];

async function runScenario(e2e, s, serverEnv, preferredLogoPath) {
    const logoPng = resolveLogoFile(
        preferredLogoPath,
        path.join(e2e.fixturesDir, `logo-${s.slug}.png`),
        [10, 95, 55],
    );
    const invalidFile = writeInvalidTextFile(path.join(e2e.fixturesDir, 'invalid.txt'));
    const entryGrade = s.grades[0];
    const gradGrade = s.grades[s.grades.length - 1];
    const entryRoom = `${entryGrade} A`;
    const gradRoom = `${gradGrade} A`;
    const mainRooms = s.grades.map((g) => `${g} A`);
    const sampleEntryStudent = s.bulkStudents[0];
    const sampleEntryStudent2 = s.bulkStudents[1];
    const sampleGradStudent = s.bulkStudents[s.bulkStudents.length - 2];
    const sampleGradStudent2 = s.bulkStudents[s.bulkStudents.length - 1];

    await e2e.phase(s.title, async () => {
        // 1. Setup dari 0 (UI murni)
        await e2e.step(`[${s.slug.toUpperCase()}] 1. Kondisi 0 & Setup Awal UI (/setup)`, async () => {
            execFileSync('php', ['artisan', 'migrate:fresh', '--force'], { cwd: repoRoot, env: serverEnv, stdio: 'pipe' });
            await e2e.context.clearCookies();

            await e2e.goto('/');
            await e2e.assertUrlIncludes('/setup');

            const optCount = await e2e.page.locator('select[name="school_type"] option').count();
            assertEqual(optCount, 3, 'jumlah opsi jenjang di /setup');

            // Negatif setup: sandi tidak cocok + file non-gambar
            await e2e.page.locator('input[name="name"]').fill(s.schoolName);
            await e2e.page.locator('input[name="admin_name"]').fill(s.proktor.name);
            await e2e.page.locator('input[name="admin_email"]').fill(s.proktor.email);
            await e2e.page.locator('input[name="admin_password"]').fill(s.proktor.pass);
            await e2e.page.locator('input[name="admin_password_confirmation"]').fill('BedaSandi99');
            await e2e.page.locator('input[name="app_logo_file"]').setInputFiles(invalidFile);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]').click(),
            ]);
            await e2e.assertUrlIncludes('/setup');
            await e2e.assertValidationError();

            // Positif setup
            await e2e.page.locator('input[name="name"]').fill(s.schoolName);
            await e2e.page.locator('select[name="school_type"]').selectOption(s.slug);
            await e2e.page.locator('input[name="npsn"]').fill(`20200${s.num}01`);
            await e2e.page.locator('input[name="address"]').fill(`Jl. Pendidikan Raya No. ${s.num}, Bandung`);
            await e2e.page.locator('input[name="app_logo_file"]').setInputFiles(logoPng);
            await e2e.page.locator('input[name="admin_name"]').fill(s.proktor.name);
            await e2e.page.locator('input[name="admin_email"]').fill(s.proktor.email);
            await e2e.page.locator('input[name="admin_password"]').fill(s.proktor.pass);
            await e2e.page.locator('input[name="admin_password_confirmation"]').fill(s.proktor.pass);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]').click(),
            ]);
            await e2e.assertUrlIncludes('/beranda');
            await e2e.assertToast(s.schoolName);
        });

        // 2. Profil Lembaga & Tahun Pelajaran
        await e2e.step(`[${s.slug.toUpperCase()}] 2. Profil Lembaga & Master Tahun Pelajaran`, async () => {
            await e2e.goto('/lembaga/profil');
            assertEqual(await e2e.page.locator('input[name="institution_label"]').inputValue(), s.expectedInstitutionLabel, 'institution_label');
            assertEqual(await e2e.page.locator('input[name="student_label"]').inputValue(), s.expectedStudentLabel, 'student_label');
            assertEqual(await e2e.page.locator('input[name="headmaster_title"]').inputValue(), s.expectedHeadmasterLabel, 'headmaster_title');

            await e2e.page.locator('input[name="mudir"]').fill(`Drs. Pimpinan ${s.schoolName}`);
            await e2e.page.locator('input[name="mudir_nip"]').fill(`19750101200501100${s.num}`);
            await e2e.page.locator('input[name="default_user_password"]').fill(s.defaultUserPass);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Profil")').click(),
            ]);
            await e2e.assertToast('berhasil');

            // Tahun Pelajaran: buat 2025/2026 -> aktifkan -> buat 2026/2027 -> pindah Genap 2025/2026
            await e2e.goto('/akademik?tab=tahun-pelajaran');
            const modalTa = e2e.page.locator('#modal-tambah-ta');
            await e2e.page.locator('button:has-text("Tambah Tahun Pelajaran")').click();
            await modalTa.waitFor({ state: 'visible' });
            await modalTa.locator('input[name="academic_year"]').fill('2025/2026');
            await modalTa.locator('select[name="semester"]').selectOption('ganjil');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalTa.locator('button[type="submit"]:has-text("Simpan ke Master")').click(),
            ]);

            const row2025 = e2e.page.locator('tr', { hasText: '2025/2026' }).first();
            if (await row2025.locator('button[type="submit"]:has-text("Aktifkan")').count()) {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    row2025.locator('button[type="submit"]:has-text("Aktifkan")').click(),
                ]);
            }

            await e2e.goto('/akademik?tab=tahun-pelajaran');
            await e2e.page.locator('button:has-text("Tambah Tahun Pelajaran")').click();
            await modalTa.waitFor({ state: 'visible' });
            await modalTa.locator('input[name="academic_year"]').fill('2026/2027');
            await modalTa.locator('select[name="semester"]').selectOption('ganjil');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalTa.locator('button[type="submit"]:has-text("Simpan ke Master")').click(),
            ]);

            await e2e.goto('/akademik');
            const formAktif = e2e.page.locator('form[action*="aktifkan-pilihan"]');
            await formAktif.locator('select[name="academic_year"]').selectOption('2025/2026');
            await formAktif.locator('select[name="semester"]').selectOption('genap');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                formAktif.locator('button[type="submit"]:has-text("Simpan Pengaturan")').click(),
            ]);
            await e2e.assertToast('Genap');
        });

        // 3. Guru, Bulk Import Guru via Excel, Edit, Nonaktif/Aktif/Hapus, & Peran
        await e2e.step(`[${s.slug.toUpperCase()}] 3. Pengguna: Tambah Manual, Bulk Import Excel, Lihat Sandi, & Peran`, async () => {
            await e2e.goto('/pengguna');
            const modalUser = e2e.page.locator('#modal-tambah-pengguna');

            const manualUsers = [
                { ...s.teachers.utama, pass: s.teachers.utama.pass },
                { ...s.teachers.proktorGuru, pass: s.teachers.proktorGuru.pass },
                { ...s.teachers.ekskulOnly, pass: s.teachers.ekskulOnly.pass },
                { name: 'Akun Dummy Hapus', email: `dummy.${s.slug}@contoh.test`, nuptk: `7900000${s.num}99`, nik: `3209000000000${s.num}99`, pass: '' },
            ];

            for (const u of manualUsers) {
                await e2e.page.locator('button:has-text("Tambah Pengguna")').click();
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
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    modalUser.locator('button[type="submit"]:has-text("Simpan Akun")').click(),
                ]);
                await e2e.assertToast(u.name);
            }

            // Lihat sandi default & hapus akun dummy
            const dummyRow = e2e.page.locator('tr', { hasText: 'Akun Dummy Hapus' }).first();
            await dummyRow.locator('button[aria-label="Lihat kata sandi"]').click();
            await dummyRow.getByText(s.defaultUserPass, { exact: false }).waitFor({ state: 'visible' });
            const dummyDd = await dummyRow.locator('button[popovertarget]').getAttribute('popovertarget');
            await e2e.confirmDialogAccept(() => e2e.openDropdownAndClick(dummyDd, 'Hapus Akun'));
            await e2e.assertToast('dihapus');

            // Download Template + Export Excel + Bulk Import banyak guru sekaligus
            await e2e.downloadAndVerify(() => e2e.page.locator('a:has-text("Export Excel")').click(), '.xlsx');
            await e2e.page.getByRole('button', { name: 'Import Excel', exact: true }).click();
            const modalImpUser = e2e.page.locator('#modal-import-pengguna');
            await modalImpUser.waitFor({ state: 'visible' });
            await e2e.downloadAndVerify(() => modalImpUser.locator('a:has-text("Download Template Excel")').click(), '.xlsx');

            const usersCsv = writeTestCsv(
                path.join(e2e.fixturesDir, `import-users-${s.slug}.csv`),
                ['Nama Lengkap', 'Alamat Email', 'NUPTK', 'NIK', 'Aktif'],
                s.bulkTeachers,
            );
            await modalImpUser.locator('input[name="excel_file"]').setInputFiles(usersCsv);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalImpUser.locator('button[type="submit"]:has-text("Mulai Import Excel")').click(),
            ]);
            await e2e.assertToast('Impor Excel selesai');

            for (const bt of s.bulkTeachers) {
                await e2e.page.locator('tr', { hasText: bt[0] }).first().waitFor({ state: 'visible' });
            }

            // Tetapkan peran Proktor untuk guru rangkap
            await e2e.goto('/administrasi/peran');
            const headers = await e2e.page.locator('table').first().locator('thead th').allInnerTexts();
            const proktorCol = headers.findIndex((h) => h.includes('Proktor'));
            const prokGuruRow = e2e.page.locator('tr', { hasText: s.teachers.proktorGuru.name }).first();
            await prokGuruRow.locator('td').nth(proktorCol).locator('input[type="checkbox"]').check();
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Pengaturan Admin & Peran")').click(),
            ]);
            await e2e.assertToast('berhasil');
        });

        // 4. Kelompok, Mapel (+ Bulk Import Excel SEMUA), Rombel Semua Tingkat, Proteksi Jenjang, & Guru Mengajar
        await e2e.step(`[${s.slug.toUpperCase()}] 4. Mapel (Import SEMUA), Semua Rombel (${s.grades.join('–')}), Proteksi Jenjang & Pengampu`, async () => {
            // Kelompok Mapel
            await e2e.goto('/lembaga/mapel?tab=kelompok');
            const modalGrp = e2e.page.locator('#modal-tambah-kelompok');
            for (const [idx, grpName] of ['Kelompok Umum', 'Kelompok Agama', 'Kelompok MIPA'].entries()) {
                await e2e.page.locator('button:has-text("Tambah Kelompok")').click();
                await modalGrp.waitFor({ state: 'visible' });
                await modalGrp.locator('input[name="name"]').fill(grpName);
                await modalGrp.locator('input[name="sort_order"]').fill(String(idx + 1));
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    modalGrp.locator('form[method="POST"] button[type="submit"]').click(),
                ]);
            }

            // Tambah Mapel manual + Samakan KKM + Edit + Hapus dummy + Bulk Import Excel (SEMUA)
            await e2e.goto('/lembaga/mapel');
            const modalSub = e2e.page.locator('#modal-tambah-mapel');
            for (const sub of [s.manualSubject, { code: 'TMP', name: 'Mapel Hapus Sementara', kkm: '70' }]) {
                await e2e.page.locator('button:has-text("Tambah Mata Pelajaran")').click();
                await modalSub.waitFor({ state: 'visible' });
                await modalSub.locator('input[name="code"]').fill(sub.code);
                await selectOptionContaining(modalSub.locator('select[name="subject_group_id"]'), 'Kelompok Umum');
                await modalSub.locator('input[name="name"]').fill(sub.name);
                await modalSub.locator(`input[name="kkm_by_level[${entryGrade}]"]`).fill(sub.kkm);
                await modalSub.locator('button:has-text("Samakan KKM")').click();
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    modalSub.locator('button[type="submit"]:has-text("Simpan")').click(),
                ]);
                await e2e.assertToast(sub.name);
            }

            // Hapus TMP
            const tmpRow = e2e.page.locator('tr', { hasText: 'TMP' }).first();
            const tmpDd = await tmpRow.locator('button[popovertarget]').getAttribute('popovertarget');
            await e2e.confirmDialogAccept(() => e2e.openDropdownAndClick(tmpDd, 'Hapus Mapel'));
            await e2e.assertToast('dihapus');

            // Export + Template + Bulk Import Mapel via CSV (SEMUA tingkat!)
            await e2e.downloadAndVerify(() => e2e.page.locator('a:has-text("Export Excel")').click(), '.xlsx');
            await e2e.page.getByRole('button', { name: 'Import Excel', exact: true }).click();
            const modalImpSub = e2e.page.locator('#modal-import-mapel');
            await modalImpSub.waitFor({ state: 'visible' });
            await e2e.downloadAndVerify(() => modalImpSub.locator('a:has-text("Download Template Excel")').click(), '.xlsx');
            const subCsv = writeTestCsv(
                path.join(e2e.fixturesDir, `import-subjects-${s.slug}.csv`),
                ['Kode Mapel', 'Nama Mata Pelajaran', 'Kelompok Mapel', 'Tingkat', 'KKM'],
                s.importSubjects,
            );
            await modalImpSub.locator('input[name="excel_file"]').setInputFiles(subCsv);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalImpSub.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertToast(s.importSubjects[0][1]);

            // Buat seluruh rombel (urutan acak) + edit & hapus dummy + cek urutan akhir + tetapkan Walas
            await e2e.goto('/lembaga/kelas');
            const modalKls = e2e.page.locator('#modal-tambah-kelas');
            for (const room of s.createRooms) {
                await e2e.page.locator('button:has-text("Tambah Rombel")').click();
                await modalKls.waitFor({ state: 'visible' });
                await modalKls.locator('select[name="grade_level"]').selectOption(room.grade);
                await modalKls.locator('input[name="name"]').fill(room.name);
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    modalKls.locator('form[method="POST"] button[type="submit"]').click(),
                ]);
                await e2e.assertToast(room.name);
            }

            // Edit dummy room -> hapus dummy room
            const dummyRoomRow = e2e.page.locator('tr', { hasText: s.dummyRoomEdit.from }).first();
            const dummyRoomDd = await dummyRoomRow.locator('button[popovertarget]').getAttribute('popovertarget');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.openDropdownAndClick(dummyRoomDd, 'Ubah Rombel'),
            ]);
            await e2e.page.locator('input[name="name"]').fill(s.dummyRoomEdit.to);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Perubahan")').click(),
            ]);
            const dummyRoomRow2 = e2e.page.locator('tr', { hasText: s.dummyRoomEdit.to }).first();
            const dummyRoomDd2 = await dummyRoomRow2.locator('button[popovertarget]').getAttribute('popovertarget');
            await e2e.confirmDialogAccept(() => e2e.openDropdownAndClick(dummyRoomDd2, 'Hapus Rombel'));
            await e2e.assertToast('dihapus');

            const actualOrder = (await e2e.page.locator('table tbody tr td:first-child').allInnerTexts()).map((t) => t.trim());
            assertEqual(JSON.stringify(actualOrder), JSON.stringify(s.expectedRoomOrder), 'urutan tabel rombel');

            // Tetapkan Wali Kelas: Guru Utama pegang kelas awal (I A / VII A / X A), Guru Proktor pegang kelas akhir (VI A / IX A / XII A)
            const entryRow = e2e.page.locator('tr', { hasText: entryRoom }).first();
            await selectOptionContaining(entryRow.locator('select[name^="homerooms["]'), s.teachers.utama.name);
            const gradRow = e2e.page.locator('tr', { hasText: gradRoom }).first();
            await selectOptionContaining(gradRow.locator('select[name^="homerooms["]'), s.teachers.proktorGuru.name);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Pengaturan Rombel")').click(),
            ]);
            await e2e.assertToast('berhasil');

            // Proteksi ubah jenjang saat sudah ada data rombel & mapel -> WAJIB ditolak
            await e2e.goto('/lembaga/profil');
            await e2e.page.locator('select[name="school_type"]').selectOption(s.incompatibleSlug);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Profil")').click(),
            ]);
            await e2e.assertValidationError('tidak dapat diubah');

            // Tugaskan Guru Utama mengampu mapel utama di SEMUA tingkat (I A..VI A / VII A..IX A / X A..XII A)
            await e2e.goto('/guru/mengajar');
            for (const roomName of mainRooms) {
                const selectKelas = e2e.page.locator('select[name="kelas"]');
                const optVal = await selectKelas.locator('option').evaluateAll((opts, target) => {
                    const m = opts.find((o) => {
                        const txt = (o.textContent || '').trim();
                        return txt === target || txt.startsWith(`${target} `) || txt.startsWith(`${target}(`);
                    });
                    return m ? m.value : '';
                }, roomName);
                if ((await selectKelas.inputValue()) !== optVal) {
                    await Promise.all([
                        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                        selectKelas.selectOption(optVal),
                    ]);
                }
                const subRow = e2e.page.locator('tr', { hasText: s.manualSubject.name }).first();
                await selectOptionContaining(subRow.locator('select[name^="teachers["]'), s.teachers.utama.name);
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('button[type="submit"]:has-text("Simpan Pengampu")').click(),
                ]);
                await e2e.assertToast(roomName);
            }
        });

        // 5. Siswa: Tambah Manual, Bulk Import Excel Banyak ke Semua Tingkat, Pindah Kelas Setingkat, Mutasi Keluar
        await e2e.step(`[${s.slug.toUpperCase()}] 5. Siswa: Manual, Bulk Import Excel ke Semua Tingkat, Pindah Kelas & Mutasi`, async () => {
            await e2e.goto('/santri');
            const modalAdd = e2e.page.locator('#modal-tambah-santri');

            for (const st of [
                s.manualStudent,
                { ...s.transferStudent, room: s.transferStudent.fromRoom, acceptedGrade: entryGrade },
                { ...s.mutationStudent, acceptedGrade: s.grades[1] ?? entryGrade },
                { nis: `${s.num}9999`, nisn: `00${s.num}999900`, name: 'Siswa Dummy Hapus', gender: 'L', room: entryRoom, acceptedGrade: entryGrade },
            ]) {
                await e2e.page.locator('button:has-text("Tambah Santri")').click();
                await modalAdd.waitFor({ state: 'visible' });
                await modalAdd.locator('input[name="nis"]').fill(st.nis);
                await modalAdd.locator('input[name="nisn"]').fill(st.nisn);
                await selectExactOption(modalAdd.locator('select[name="classroom_id"]'), st.room);
                await modalAdd.locator('input[name="name"]').fill(st.name);
                await modalAdd.locator('select[name="gender"]').selectOption(st.gender);
                await modalAdd.locator('select[name="accepted_grade"]').selectOption(st.acceptedGrade);
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    modalAdd.locator('button[type="submit"]:has-text("Simpan")').click(),
                ]);
                await e2e.assertToast(st.name);
            }

            // Hapus siswa dummy
            const dummyStRow = e2e.page.locator('tr', { hasText: 'Siswa Dummy Hapus' }).first();
            const dummyStDd = await dummyStRow.locator('button[popovertarget]').getAttribute('popovertarget');
            await e2e.confirmDialogAccept(() => e2e.openDropdownAndClick(dummyStDd, 'Hapus Santri'));
            await e2e.assertToast('dihapus');

            // Export + Template + Bulk Import banyak siswa sekaligus ke semua tingkat
            await e2e.downloadAndVerify(() => e2e.page.locator('a:has-text("Export Excel")').click(), '.xlsx');
            await e2e.page.getByRole('button', { name: 'Import Excel', exact: true }).click();
            const modalImpSt = e2e.page.locator('#modal-import-santri');
            await modalImpSt.waitFor({ state: 'visible' });
            await e2e.downloadAndVerify(() => modalImpSt.locator('a:has-text("Download Template Excel")').click(), '.xlsx');

            const stCsv = writeTestCsv(
                path.join(e2e.fixturesDir, `import-students-${s.slug}.csv`),
                [
                    'NIS', 'NISN', 'Nama Lengkap Santri', 'L/P', 'Rombel', 'Tempat Lahir',
                    'Tanggal Lahir', 'Agama', 'Status Keluarga', 'Anak Ke', 'Telpon Santri', 'Alamat Santri',
                    'Sekolah Asal', 'Tanggal Diterima', 'Terima di Kelas',
                ],
                s.bulkStudents,
            );
            await modalImpSt.locator('input[name="excel_file"]').setInputFiles(stCsv);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalImpSt.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertToast(s.bulkStudents[0][2]);

            // Cek semua siswa hasil bulk import muncul
            for (const row of s.bulkStudents) {
                await e2e.page.locator('tr', { hasText: row[2] }).first().waitFor({ state: 'visible' });
            }

            // Pindah kelas setingkat: pastikan dropdown tujuan HANYA menampilkan rombel setingkat!
            await e2e.goto('/santri/pindah-kelas');
            await selectOptionContaining(e2e.page.locator('select[name="student_id"]'), s.transferStudent.name);
            const targetOpts = await e2e.page.locator('select[name="to_classroom_id"] option').allInnerTexts();
            const targetList = targetOpts.map((t) => t.trim()).filter((t) => t !== 'Pilih rombel tujuan' && t !== '');
            if (!targetList.some((t) => t.includes(s.transferStudent.toRoom)) || targetList.some((t) => t.includes(gradRoom))) {
                throw new Error(`Filter pindah kelas setingkat bocor! Opsi tampil: [${targetList.join(' | ')}]`);
            }
            await selectOptionContaining(e2e.page.locator('select[name="to_classroom_id"]'), s.transferStudent.toRoom);
            await e2e.page.locator('input[name="reason"]').fill('Penyesuaian rombel paralel');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('main button[type="submit"]:has-text("Proses Pindah Kelas")').click(),
            ]);
            await e2e.assertToast('Penyesuaian rombel paralel');

            // Mutasi keluar 1 siswa
            await e2e.goto('/santri/alumni-mutasi');
            await e2e.page.getByRole('button', { name: 'Catat Mutasi Keluar', exact: true }).click();
            const modalMut = e2e.page.locator('#modal-mutasi-keluar');
            await modalMut.waitFor({ state: 'visible' });
            await selectOptionContaining(modalMut.locator('select[name="student_id"]'), s.mutationStudent.name);
            await modalMut.locator('select[name="category"]').selectOption('transferred');
            await modalMut.locator('input[name="mutation_date"]').fill('2026-10-01');
            await modalMut.locator('input[name="destination_school"]').fill('Lembaga Tujuan Lain');
            await modalMut.locator('textarea[name="reason"]').fill('Pindah domisili');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalMut.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertToast(s.mutationStudent.name);

            // Buat Master Ekstrakurikuler diampu Pembina Ekskul
            await e2e.goto('/rapor/ekstrakurikuler');
            await e2e.page.locator('button:has-text("Tambah Ekstrakurikuler")').click();
            const modalEk = e2e.page.locator('#modal-tambah-ekskul');
            await modalEk.waitFor({ state: 'visible' });
            await modalEk.locator('input[name="name"]').fill(s.ekskulName);
            await selectOptionContaining(modalEk.locator('select[name="coordinator_id"]'), s.teachers.ekskulOnly.name);
            await modalEk.locator('input[name="schedule"]').fill('Sabtu, 15.00 WIB');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalEk.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertToast(s.ekskulName);
        });

        // 6. Pembina Ekskul Login via UI -> Tambah Peserta Lintas Tingkat -> Input Nilai Ekskul
        await e2e.step(`[${s.slug.toUpperCase()}] 6. Pembina Ekskul: Daftarkan Siswa & Input Nilai Ekskul`, async () => {
            await e2e.logout();
            await e2e.login(s.teachers.ekskulOnly.nuptk, s.teachers.ekskulOnly.pass);
            await e2e.assertUrlIncludes('/beranda');

            await e2e.expectForbidden('/pengguna', 'Pembina Ekskul');
            await e2e.expectForbidden('/rapor', 'Pembina Ekskul');

            await e2e.goto('/beranda');
            const ekskulDetails = e2e.page.locator('aside details', { hasText: 'Ekstrakurikuler' });
            await ekskulDetails.waitFor({ state: 'visible' });
            if ((await ekskulDetails.getAttribute('open')) === null) {
                await ekskulDetails.locator('> summary').click();
            }
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                ekskulDetails.locator('a', { hasText: s.ekskulName }).first().click(),
            ]);
            await e2e.assertUrlIncludes('/tugas-tambahan/ekstrakurikuler');

            // Daftarkan siswa tingkat awal & siswa tingkat akhir ke ekskul yang sama
            await e2e.page.locator('button:has-text("Tambah Peserta")').click();
            const modalPeserta = e2e.page.locator('#modal-tambah-peserta-ekskul');
            await modalPeserta.waitFor({ state: 'visible' });
            await modalPeserta.locator('tr', { hasText: sampleEntryStudent[2] }).locator('input[type="checkbox"]').check();
            await modalPeserta.locator('tr', { hasText: sampleGradStudent[2] }).locator('input[type="checkbox"]').check();
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                modalPeserta.locator('button[type="submit"]:has-text("Daftarkan")').click(),
            ]);
            await e2e.assertToast('berhasil');

            // Negatif nilai > 100
            await e2e.page.locator('tr', { hasText: sampleEntryStudent[2] }).locator('input[name$="[score]"]').fill('125');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Nilai Ekskul")').click(),
            ]);
            await e2e.assertValidationError();

            // Positif nilai valid untuk kedua siswa
            const rowEntryEk = e2e.page.locator('tr', { hasText: sampleEntryStudent[2] }).first();
            await rowEntryEk.locator('input[name$="[score]"]').fill('94');
            await rowEntryEk.locator('select[name$="[predicate]"]').selectOption('Sangat Baik');
            await rowEntryEk.locator('input[name$="[note]"]').fill('Aktif dan berprestasi di kegiatan ekskul');

            const rowGradEk = e2e.page.locator('tr', { hasText: sampleGradStudent[2] }).first();
            await rowGradEk.locator('input[name$="[score]"]').fill('90');
            await rowGradEk.locator('select[name$="[predicate]"]').selectOption('Sangat Baik');
            await rowGradEk.locator('input[name$="[note]"]').fill('Teladan bagi adik kelas');

            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Nilai Ekskul")').click(),
            ]);
            await e2e.assertToast('disimpan');

            // Cek nilai tersimpan persis setelah reload
            await e2e.goto('/tugas-tambahan/ekstrakurikuler');
            assertEqual(await e2e.page.locator('tr', { hasText: sampleEntryStudent[2] }).locator('input[name$="[score]"]').inputValue(), '94', 'nilai ekskul entry');
            assertEqual(await e2e.page.locator('tr', { hasText: sampleGradStudent[2] }).locator('input[name$="[score]"]').inputValue(), '90', 'nilai ekskul grad');
        });

        // 7. Guru Mapel Input Nilai SEMUA Tingkat + Matematika HPA + Import Excel Sumatif & SAS + Wali Kelas
        await e2e.step(`[${s.slug.toUpperCase()}] 7. Guru Mapel: Bobot, Sumatif, Import Excel, SAS, Hitung HPA=88, Kirim & Walas`, async () => {
            await e2e.logout();
            await e2e.login(s.teachers.utama.email, s.teachers.utama.pass);
            await e2e.assertUrlIncludes('/beranda');

            for (const roomName of mainRooms) {
                const isFirstOrLast = roomName === entryRoom || roomName === gradRoom;

                await e2e.goto(`/penilaian/bobot?mapel=${s.manualSubject.code}&kelas=${encodeURIComponent(roomName)}`);
                await e2e.page.locator('input[name="weekly_hours"]').fill('4');
                await e2e.page.locator('input[name="weight_nh"]').fill('40');
                await e2e.page.locator('input[name="weight_pts"]').fill('20');
                await e2e.page.locator('input[name="weight_pas"]').fill('40');
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('button[type="submit"]:has-text("Simpan")').click(),
                ]);
                await e2e.assertToast('Bobot');

                // Sumatif: tambah TP 1
                await e2e.goto(`/penilaian/sumatif?mapel=${s.manualSubject.code}&kelas=${encodeURIComponent(roomName)}`);
                await e2e.page.locator('button[data-sumatif-open-create]').click();
                const mSum = e2e.page.locator('#modal-tambah-nh');
                await mSum.waitFor({ state: 'visible' });
                await mSum.locator('input[name="tp_number"]').fill('1');
                await mSum.locator('textarea[name="material_summary"]').fill(`Materi Inti ${roomName}`);
                await mSum.locator('input[data-sumatif-bulk]').fill('90');
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    mSum.locator('form[method="POST"] button[type="submit"]').click(),
                ]);
                await e2e.assertToast('TP 1');

                if (isFirstOrLast) {
                    const targetSt = roomName === entryRoom ? sampleEntryStudent : sampleGradStudent;
                    const targetSt2 = roomName === entryRoom ? sampleEntryStudent2 : sampleGradStudent2;
                    const sumRows = [
                        [targetSt[0], targetSt[1], targetSt[2], targetSt[3], '90'],
                        [targetSt2[0], targetSt2[1], targetSt2[2], targetSt2[3], '80'],
                    ];
                    if (roomName === entryRoom) {
                        sumRows.push([s.manualStudent.nis, s.manualStudent.nisn, s.manualStudent.name, s.manualStudent.gender, '85']);
                    }
                    await e2e.downloadAndVerify(
                        () => e2e.openDropdownAndClick('aksi-excel-sumatif', 'Download Template / Export'),
                        '.xlsx',
                    );
                    await e2e.openDropdownAndClick('aksi-excel-sumatif', 'Import Nilai Excel');
                    const mImpSum = e2e.page.locator('#modal-import-sumatif');
                    await mImpSum.waitFor({ state: 'visible' });
                    const sumCsv = writeTestCsv(
                        path.join(e2e.fixturesDir, `import-sumatif-${s.slug}-${roomName.replace(/\s+/g, '')}.csv`),
                        ['NIS', 'NISN', 'Nama Santri', 'L/P', 'TP 1'],
                        sumRows,
                    );
                    await mImpSum.locator('input[name="excel_file"]').setInputFiles(sumCsv);
                    await Promise.all([
                        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                        mImpSum.locator('form[method="POST"] button[type="submit"]').click(),
                    ]);
                    await e2e.assertToast('sumatif');
                }

                // SAS: PTS=80, PAS=90 -> HPA dengan bobot 40/20/40 = 0.4*90 + 0.2*80 + 0.4*90 = 36 + 16 + 36 = 88
                await e2e.goto(`/penilaian/sas?mapel=${s.manualSubject.code}&kelas=${encodeURIComponent(roomName)}`);
                if (isFirstOrLast) {
                    const targetSt = roomName === entryRoom ? sampleEntryStudent : sampleGradStudent;
                    const targetSt2 = roomName === entryRoom ? sampleEntryStudent2 : sampleGradStudent2;
                    const sasRows = [
                        [targetSt[0], targetSt[1], targetSt[2], targetSt[3], '80', '90'],
                        [targetSt2[0], targetSt2[1], targetSt2[2], targetSt2[3], '80', '80'],
                    ];
                    if (roomName === entryRoom) {
                        sasRows.push([s.manualStudent.nis, s.manualStudent.nisn, s.manualStudent.name, s.manualStudent.gender, '85', '85']);
                    }
                    await e2e.downloadAndVerify(() => e2e.page.locator('a:has-text("Download Template / Export Excel")').click(), '.xlsx');
                    await e2e.page.getByRole('button', { name: 'Import Excel', exact: true }).click();
                    const mImpSas = e2e.page.locator('#modal-import-sas');
                    await mImpSas.waitFor({ state: 'visible' });
                    const sasCsv = writeTestCsv(
                        path.join(e2e.fixturesDir, `import-sas-${s.slug}-${roomName.replace(/\s+/g, '')}.csv`),
                        ['NIS', 'NISN', 'Nama Santri', 'L/P', 'PTS', 'PAS / SAS'],
                        sasRows,
                    );
                    await mImpSas.locator('input[name="excel_file"]').setInputFiles(sasCsv);
                    await Promise.all([
                        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                        mImpSas.locator('form[method="POST"] button[type="submit"]').click(),
                    ]);
                    await e2e.assertToast('PTS/PAS');
                } else {
                    await e2e.page.locator('input[name^="pts["]').first().fill('80');
                    await e2e.page.locator('input[name^="pas["]').first().fill('90');
                    await Promise.all([
                        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                        e2e.page.locator('button[name="action"][value="save"]').last().click(),
                    ]);
                    await e2e.assertToast('disimpan');
                }

                // Verifikasi Nilai Rapor = 88 pada tabel /penilaian + Kirim Nilai!
                await e2e.goto(`/penilaian?mapel=${s.manualSubject.code}&kelas=${encodeURIComponent(roomName)}`);
                const firstCheckName = roomName === entryRoom ? sampleEntryStudent[2] : (roomName === gradRoom ? sampleGradStudent[2] : null);
                if (firstCheckName) {
                    const rowGrade = e2e.page.locator('tr', { hasText: firstCheckName }).first();
                    const hpaCell = (await rowGrade.locator('td').nth(6).innerText()).trim();
                    assertEqual(hpaCell, '88', `HPA ${firstCheckName} di ${roomName}`);
                }

                await e2e.page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
                const mKirim = e2e.page.locator('#modal-kirim-nilai');
                await mKirim.waitFor({ state: 'visible' });
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    mKirim.locator('form[method="POST"] button[type="submit"]').click(),
                ]);
                await e2e.assertToast('Terkirim');
            }

            // Wali Kelas (Entry Grade): Absensi, Prestasi, Catatan
            await e2e.goto('/wali-kelas/absensi-kepribadian');
            const absRow = e2e.page.locator('tr', { hasText: sampleEntryStudent[2] }).first();
            await absRow.locator('input[name$="[sick]"]').fill('1');
            await absRow.locator('input[name$="[permission]"]').fill('1');
            await absRow.locator('input[name$="[absent]"]').fill('0');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"]:has-text("Simpan Absensi")').click(),
            ]);
            await e2e.assertToast('disimpan');

            await e2e.goto('/wali-kelas/prestasi');
            await e2e.page.locator('button:has-text("Tambah Prestasi")').click();
            const mPrest = e2e.page.locator('#modal-tambah-prestasi');
            await mPrest.waitFor({ state: 'visible' });
            await selectOptionContaining(mPrest.locator('select[name="student_id"]'), sampleEntryStudent[2]);
            await mPrest.locator('select[name="type"]').selectOption('Akademik');
            await mPrest.locator('textarea[name="title"]').fill(`Juara 1 Olimpiade ${s.schoolName}`);
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mPrest.locator('form[method="POST"] button[type="submit"]').click(),
            ]);

            await e2e.goto('/wali-kelas/catatan');
            await e2e.page.locator('tr', { hasText: sampleEntryStudent[2] }).locator('textarea[name^="notes["]').fill('Terus pertahankan prestasi belajar.');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"][form="form-catatan-walas"]').click(),
            ]);
            await e2e.assertToast('disimpan');
        });

        // 8. Guru+Proktor Switch Mode (Status Nilai Buka Kunci) + Walas Kelas Akhir
        await e2e.step(`[${s.slug.toUpperCase()}] 8. Rangkap Guru+Proktor: Status Nilai (Buka Kunci) & Catatan Kelas Akhir`, async () => {
            await e2e.logout();
            await e2e.login(s.teachers.proktorGuru.email, s.teachers.proktorGuru.pass);

            // Sebagai Walas kelas akhir: isi catatan kelas akhir
            await e2e.goto('/wali-kelas/catatan');
            await e2e.page.locator('tr', { hasText: sampleGradStudent[2] }).locator('textarea[name^="notes["]').fill('Siap menghadapi ujian akhir jenjang.');
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('button[type="submit"][form="form-catatan-walas"]').click(),
            ]);
            await e2e.assertToast('disimpan');

            // Switch ke Mode Admin -> Buka Kunci kelas entry di /rapor/status-nilai
            const adminBtn = e2e.page.locator('header button:has-text("Mode Admin")');
            if (await adminBtn.count()) {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    adminBtn.click(),
                ]);
            }
            await e2e.goto('/rapor/status-nilai');
            const selectKelas = e2e.page.locator('select[name="kelas"]');
            const entryRoomOpt = await selectKelas.locator('option', { hasText: entryRoom }).first().getAttribute('value');
            if (entryRoomOpt && (await selectKelas.inputValue()) !== entryRoomOpt) {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    selectKelas.selectOption(entryRoomOpt),
                ]);
            }
            const statusRow = e2e.page.locator('tr', { hasText: s.manualSubject.name }).first();
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                statusRow.locator('button:has-text("Buka Kunci")').click(),
            ]);
            await e2e.assertToast('dibuka');

            // Login Guru Utama kembali untuk Kirim Ulang nilai yang barusan dibuka kuncinya
            await e2e.logout();
            await e2e.login(s.teachers.utama.email, s.teachers.utama.pass);
            await e2e.goto(`/penilaian?mapel=${s.manualSubject.code}&kelas=${encodeURIComponent(entryRoom)}`);
            await e2e.page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
            const mKirim2 = e2e.page.locator('#modal-kirim-nilai');
            await mKirim2.waitFor({ state: 'visible' });
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                mKirim2.locator('form[method="POST"] button[type="submit"]').click(),
            ]);
            await e2e.assertToast('Terkirim');
        });

        // 9. Proktor: Pengaturan Cetak, Cetak Semua Dokumen PDF + Legger Excel Semua Tingkat, Backup/Restore, Kenaikan Kelas & Arsip
        await e2e.step(`[${s.slug.toUpperCase()}] 9. Cetak Rapor & Legger Semua Tingkat (${s.grades.join('–')}), Backup .rdm, Naik Kelas & Arsip`, async () => {
            await e2e.logout();
            await e2e.login(s.proktor.email, s.proktor.pass);

            await e2e.goto('/rapor/pengaturan-cetak');
            await e2e.page.locator('select[name="print_logo_left_mode"]').selectOption('custom');
            await e2e.page.locator('input[name="print_logo_left_file"]').setInputFiles(logoPng);
            await e2e.page.locator('select[name="print_logo_right_mode"]').selectOption('custom');
            await e2e.page.locator('input[name="print_logo_right_file"]').setInputFiles(logoPng);
            await e2e.page.locator('input[name="report_place"]').fill('Bandung');
            await e2e.page.locator('input[name="report_date"]').fill('2026-06-20');
            await e2e.page.locator('input[name="watermark_text"]').fill(`ASLI ${s.slug.toUpperCase()}`);
            await e2e.page.locator('input[name="show_watermark"]').check();
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                e2e.page.locator('main button[type="submit"]:has-text("Simpan Pengaturan Cetak")').click(),
            ]);
            await e2e.assertToast('berhasil');

            await e2e.goto('/rapor');
            const tingkatOpts = (await e2e.page.locator('select[name="tingkat"] option').allInnerTexts()).map((t) => t.trim());
            assertEqual(JSON.stringify(tingkatOpts), JSON.stringify(s.grades), 'urutan filter tingkat di /rapor');

            // Uji cetak di setiap tingkat (dari kelas awal sampai kelas akhir)
            for (const g of s.grades) {
                if ((await e2e.page.locator('select[name="tingkat"]').inputValue()) !== g) {
                    await Promise.all([
                        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                        e2e.page.locator('select[name="tingkat"]').selectOption(g),
                    ]);
                }
                const roomName = `${g} A`;
                await selectExactOption(e2e.page.locator('select[name="kelas"]'), roomName);
                await e2e.page.waitForLoadState('networkidle');

                if (g === entryGrade || g === gradGrade) {
                    const targetSt = g === entryGrade ? sampleEntryStudent : sampleGradStudent;
                    const rowSt = e2e.page.locator('tr', { hasText: targetSt[2] }).first();
                    await e2e.openPrintTabAndVerify(
                        () => rowSt.locator('a:has-text("Rapor")').click(),
                        [
                            targetSt[2],
                            s.manualSubject.name,
                            '88',
                            s.ekskulName,
                            'Sangat Baik',
                            g === entryGrade ? 'Aktif dan berprestasi' : 'Teladan bagi adik kelas',
                            `ASLI ${s.slug.toUpperCase()}`,
                        ],
                    );
                    await e2e.openPrintTabAndVerify(() => rowSt.locator('a:has-text("Nilai")').click(), [targetSt[2], '88']);
                    await e2e.openPrintTabAndVerify(() => rowSt.locator('a:has-text("Rekap")').click(), [targetSt[2]]);
                    const ddId = await rowSt.locator('button[popovertarget]').getAttribute('popovertarget');
                    await e2e.openPrintTabAndVerify(() => e2e.openDropdownAndClick(ddId, 'Sampul'), [targetSt[2]]);
                    await e2e.openPrintTabAndVerify(() => e2e.openDropdownAndClick(ddId, 'Identitas'), [targetSt[2]]);
                    await e2e.openPrintTabAndVerify(() => e2e.openDropdownAndClick(ddId, 'Lampiran'), [targetSt[2]]);
                    await e2e.openPrintTabAndVerify(() => e2e.page.getByRole('link', { name: 'Semua Rapor', exact: true }).click(), [targetSt[2]]);
                    await e2e.openPrintTabAndVerify(() => e2e.page.getByRole('link', { name: 'Legger PDF', exact: true }).click(), [targetSt[2]]);
                } else {
                    await e2e.openPrintTabAndVerify(() => e2e.page.getByRole('link', { name: 'Legger PDF', exact: true }).click(), [roomName]);
                }
                await e2e.downloadAndVerify(() => e2e.page.getByRole('link', { name: 'Legger Excel', exact: true }).click(), '.xlsx');
            }

            // Backup & Restore (.rdm)
            await e2e.goto('/administrasi/backup-restore');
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
            if (!rawJson.app_version || !rawJson.tables?.students || !rawJson.tables?.final_grades || !rawJson.tables?.student_extracurriculars) {
                throw new Error('File cadangan .rdm tidak lengkap.');
            }
            await e2e.page.locator('input[name="backup_file"]').setInputFiles(downloadedBackup.path);
            await e2e.confirmDialogAccept(() => e2e.page.locator('button[type="submit"]:has-text("Pulihkan Data")').click());
            await e2e.assertToast('dipulihkan');

            // Buka Tahun Ajaran Baru 2026/2027 (dengan 1 siswa tinggal kelas!)
            await e2e.goto('/akademik?tab=tahun-pelajaran');
            const formTransition = e2e.page.locator('form[action*="tahun-ajaran-baru"]');
            const formText = await formTransition.innerText();
            for (const expectedText of s.previewExpectations) {
                if (!formText.includes(expectedText)) {
                    throw new Error(`Preview transisi tidak menampilkan "${expectedText}".`);
                }
            }
            await formTransition.locator('select[name="academic_year"]').selectOption('2026/2027');
            await formTransition.locator('select[name="semester"]').selectOption('ganjil');
            await formTransition.locator('input[name="confirm_academic_year"]').fill('2026/2027');

            const retainDetails = formTransition.locator('details', { hasText: 'Pengecualian Tinggal Kelas' });
            await retainDetails.locator('> summary').click();
            await retainDetails.locator('label', { hasText: s.retainedStudentName }).locator('input[type="checkbox"]').check();

            await e2e.confirmDialogAccept(() => formTransition.locator('button[type="submit"]:has-text("Proses & Aktifkan Tahun Ajaran Baru")').click());
            await e2e.assertToast('berhasil');

            // Verifikasi naik kelas & tinggal kelas
            await e2e.goto('/santri');
            for (const p of s.promotionChecks) {
                const row = e2e.page.locator('tr', { hasText: p.name }).first();
                const text = await row.innerText();
                if (!text.includes(p.expectedRoom)) {
                    throw new Error(`${p.name} seharusnya di "${p.expectedRoom}", aktual: ${text}`);
                }
            }

            // Verifikasi lulus ke Alumni
            await e2e.goto('/santri/alumni-mutasi');
            const alumniRow = e2e.page.locator('tr', { hasText: s.graduatedStudentName }).first();
            if (!(await alumniRow.innerText()).includes('Alumni (Lulus)')) {
                throw new Error(`${s.graduatedStudentName} seharusnya berstatus Alumni (Lulus).`);
            }

            // Verifikasi Arsip Rapor periode 2025/2026 tetap bisa cetak rapor alumni!
            await e2e.goto('/rapor/arsip');
            if ((await e2e.page.locator('select[name="tingkat"]').inputValue()) !== gradGrade) {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('select[name="tingkat"]').selectOption(gradGrade),
                ]);
            }
            await selectExactOption(e2e.page.locator('select[name="kelas"]'), gradRoom);
            const archiveRow = e2e.page.locator('tr', { hasText: s.graduatedStudentName }).first();
            await e2e.openPrintTabAndVerify(() => archiveRow.locator('a:has-text("Rapor")').click(), [s.graduatedStudentName, '88']);
        });
    });
}

async function main() {
    const opts = parseArgs(process.argv.slice(2));
    const baseUrl = `http://127.0.0.1:${opts.port}`;
    const trackedDirs = [
        path.join(repoRoot, 'storage/app/public/app-logos'),
        path.join(repoRoot, 'storage/app/public/print-logos'),
        path.join(repoRoot, 'storage/app/backups'),
    ];
    const initialStorageSnapshot = snapshotFiles(trackedDirs);
    const tmpDir = path.join(repoRoot, 'storage/app/e2e-tmp');
    const sqlitePath = path.join(tmpDir, 'all-levels-demo.sqlite');
    const fixturesDir = path.join(tmpDir, 'fixtures');
    const downloadsDir = path.join(tmpDir, 'downloads');

    fs.mkdirSync(fixturesDir, { recursive: true });
    fs.mkdirSync(downloadsDir, { recursive: true });
    fs.writeFileSync(sqlitePath, '');

    const serverEnv = {
        ...process.env,
        APP_URL: baseUrl,
        DB_CONNECTION: 'sqlite',
        DB_DATABASE: sqlitePath,
        DB_URL: '',
        MAIL_MAILER: 'log',
        CACHE_STORE: 'file',
        SESSION_DRIVER: 'file',
    };

    console.log('\n\x1b[35m============================================================\x1b[0m');
    console.log(' RDM — Full E2E Semua Jenjang & Fitur (Kelas I s.d. XII)');
    console.log(` DB Terisolasi : ${sqlitePath}`);
    console.log(` URL Uji       : ${baseUrl}`);
    console.log(` Kecepatan     : ${opts.headless ? 'Headless' : `slowMo=${opts.slowMo}ms, jeda=${opts.watchPauseMs}ms`}`);
    console.log('\x1b[35m============================================================\x1b[0m');

    execFileSync('php', ['artisan', 'config:clear'], { cwd: repoRoot, env: serverEnv, stdio: 'pipe' });
    execFileSync('php', ['artisan', 'view:clear'], { cwd: repoRoot, env: serverEnv, stdio: 'pipe' });

    const serveProc = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${opts.port}`, '--no-reload'], {
        cwd: repoRoot,
        env: serverEnv,
        stdio: ['ignore', 'pipe', 'pipe'],
    });

    let serverLog = '';
    serveProc.stdout.on('data', (d) => {
        serverLog += d.toString();
    });
    serveProc.stderr.on('data', (d) => {
        serverLog += d.toString();
    });

    const stopServer = () => {
        if (!serveProc.killed && serveProc.pid) {
            if (process.platform === 'win32') {
                try {
                    execFileSync('taskkill', ['/F', '/T', '/PID', String(serveProc.pid)], { stdio: 'ignore' });
                } catch {}
            } else {
                serveProc.kill('SIGTERM');
            }
        }
    };
    process.on('SIGINT', () => {
        stopServer();
        process.exit(130);
    });

    let browser;
    let e2e;
    try {
        await waitForHttpReady(baseUrl);
        browser = await launchBrowser(opts);
        const context = await browser.newContext({
            viewport: { width: 1366, height: 850 },
            acceptDownloads: true,
        });
        const page = await context.newPage();
        page.setDefaultTimeout(20000);

        e2e = new E2ERunnerContext({
            page,
            context,
            baseUrl,
            fixturesDir,
            downloadsDir,
            showHud: !opts.noHud,
            watchPauseMs: opts.watchPauseMs,
        });

        const preferredLogoPath = opts.logo || (fs.existsSync(DEFAULT_REAL_LOGO_PATH) ? DEFAULT_REAL_LOGO_PATH : null);
        if (opts.logo && (!fs.existsSync(opts.logo) || !fs.statSync(opts.logo).isFile())) {
            throw new Error(`File logo untuk --logo tidak ditemukan: ${opts.logo}`);
        }

        for (const scenario of SCENARIOS) {
            if (opts.only && !opts.only.includes(scenario.num)) {
                continue;
            }
            await runScenario(e2e, scenario, serverEnv, preferredLogoPath);
        }

        console.log('\n\x1b[32m============================================================\x1b[0m');
        console.log(`\x1b[32m SEMUA ${e2e.passedSteps.length} SKENARIO LENGKAP (KELAS I–XII) LULUS 100%!\x1b[0m`);
        console.log('\x1b[32m============================================================\x1b[0m\n');
    } catch (err) {
        console.error(`\n\x1b[31m[E2E GAGAL] ${err.message}\x1b[0m`);
        if (e2e?.page) {
            const shotPath = path.join(tmpDir, 'all-levels-failure.png');
            try {
                await e2e.page.screenshot({ path: shotPath, fullPage: true });
                console.error(`Screenshot kegagalan disimpan di: ${shotPath}`);
            } catch {}
        }
        if (serverLog.trim()) {
            console.error('\n--- Log Terakhir Server Laravel ---\n' + serverLog.slice(-1200));
        }
        process.exitCode = 1;
    } finally {
        if (browser) {
            await browser.close().catch(() => {});
        }
        stopServer();
        if (!opts.keepFiles) {
            cleanupNewFiles(trackedDirs, initialStorageSnapshot);
        }
        if (!opts.keepFiles && process.exitCode !== 1) {
            fs.rmSync(tmpDir, { recursive: true, force: true });
        }
    }
}

main();
