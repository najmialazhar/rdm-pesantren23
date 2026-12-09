import { execFileSync, spawn } from 'node:child_process';
import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright-core';
import { E2ERunnerContext } from './lib/helpers.mjs';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const repoRoot = path.resolve(__dirname, '../..');

function stripQuotes(val) {
    const text = String(val ?? '').trim();
    if ((text.startsWith('"') && text.endsWith('"')) || (text.startsWith("'") && text.endsWith("'"))) {
        return text.slice(1, -1);
    }
    return text;
}

function parseArgs(argv) {
    const opts = {
        headless: false,
        slowMo: 420,
        fast: false,
        santai: false,
        port: 8016,
        db: null,
        browser: 'auto',
        noHud: false,
        keepChanges: false,
        proktorLogin: 'proktor.e2e@madrasah.test',
        proktorPassword: 'Proktor#2026',
        mudirLogin: 'mudir@madrasah.test',
        mudirPassword: 'Mudir#2026',
    };

    for (const arg of argv) {
        if (arg === '--headless') opts.headless = true;
        else if (arg === '--fast') {
            opts.fast = true;
            opts.slowMo = 30;
        } else if (arg === '--santai') {
            opts.santai = true;
            opts.slowMo = 650;
        } else if (arg === '--no-hud') opts.noHud = true;
        else if (arg === '--keep-changes') opts.keepChanges = true;
        else if (arg.startsWith('--slow=')) opts.slowMo = Math.max(0, Number(arg.slice(7)) || 0);
        else if (arg.startsWith('--port=')) opts.port = Number(arg.slice(7)) || 8016;
        else if (arg.startsWith('--db=')) opts.db = stripQuotes(arg.slice(5));
        else if (arg.startsWith('--browser=')) opts.browser = stripQuotes(arg.slice(10));
        else if (arg.startsWith('--proktor-login=')) opts.proktorLogin = stripQuotes(arg.slice(16));
        else if (arg.startsWith('--proktor-password=')) opts.proktorPassword = stripQuotes(arg.slice(19));
        else if (arg.startsWith('--mudir-login=')) opts.mudirLogin = stripQuotes(arg.slice(14));
        else if (arg.startsWith('--mudir-password=')) opts.mudirPassword = stripQuotes(arg.slice(17));
    }

    if (opts.headless && !argv.some((a) => a.startsWith('--slow='))) {
        opts.slowMo = 0;
    }

    return opts;
}

function readEnvFile() {
    const envPath = path.join(repoRoot, '.env');
    if (!fs.existsSync(envPath)) {
        throw new Error('File .env tidak ditemukan di root proyek.');
    }
    const env = {};
    for (const rawLine of fs.readFileSync(envPath, 'utf8').split(/\r?\n/)) {
        const line = rawLine.trim();
        if (!line || line.startsWith('#') || !line.includes('=')) continue;
        const eqIdx = line.indexOf('=');
        const key = line.slice(0, eqIdx).trim();
        const val = stripQuotes(line.slice(eqIdx + 1));
        env[key] = val;
    }
    return env;
}

/**
 * Baca data DB lokal yang sudah ada (read-only) tanpa mereset/mengubah apa pun.
 */
function inspectExistingDatabase(serverEnv, opts) {
    const phpCode = `
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', getenv('RDM_DB_HOST'), getenv('RDM_DB_PORT'), getenv('RDM_DB_NAME'));
        $pdo = new PDO($dsn, getenv('RDM_DB_USER'), getenv('RDM_DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        $school = $pdo->query('SELECT id, name FROM school_profiles LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $period = $pdo->query('SELECT id, academic_year, semester FROM academic_periods WHERE is_active = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (! $school || ! $period) {
            echo json_encode(['ok' => false, 'reason' => 'Database belum di-setup atau periode aktif belum tersedia. Jalankan run-full-e2e.mjs terlebih dahulu.']);
            exit(0);
        }

        $findUser = $pdo->prepare('SELECT id, name, email, nuptk, nik, is_active FROM users WHERE email = ? OR nuptk = ? OR nik = ? LIMIT 1');
        $findUser->execute([getenv('RDM_MUDIR_LOGIN'), getenv('RDM_MUDIR_LOGIN'), getenv('RDM_MUDIR_LOGIN')]);
        $mudir = $findUser->fetch(PDO::FETCH_ASSOC);

        $findProktor = $pdo->prepare('SELECT id, name, email, nuptk FROM users WHERE email = ? OR nuptk = ? LIMIT 1');
        $findProktor->execute([getenv('RDM_PROKTOR_LOGIN'), getenv('RDM_PROKTOR_LOGIN')]);
        $proktor = $findProktor->fetch(PDO::FETCH_ASSOC);
        if (! $proktor) {
            $proktor = $pdo->query("SELECT u.id, u.name, u.email, u.nuptk FROM users u JOIN role_user ru ON ru.user_id = u.id JOIN roles r ON r.id = ru.role_id WHERE r.slug IN ('superadmin', 'proktor') AND u.is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        }

        if (! $mudir) {
            echo json_encode(['ok' => false, 'reason' => 'Akun Mudir (' . getenv('RDM_MUDIR_LOGIN') . ') tidak ditemukan di database. Jalankan run-full-e2e.mjs dulu atau gunakan --mudir-login=...']);
            exit(0);
        }

        $classStmt = $pdo->prepare("
            SELECT c.id, c.name, c.grade_level, c.homeroom_teacher_id,
                (SELECT COUNT(*) FROM student_enrollments se JOIN students s ON s.id = se.student_id WHERE se.classroom_id = c.id AND se.academic_period_id = c.academic_period_id AND se.is_active = 1 AND s.status = 'active') AS active_students
            FROM classrooms c
            WHERE c.academic_period_id = ?
            ORDER BY c.grade_level, c.name
        ");
        $classStmt->execute([$period['id']]);
        $classrooms = $classStmt->fetchAll(PDO::FETCH_ASSOC);

        $fallbackTeachers = $pdo->prepare("
            SELECT DISTINCT u.id, u.name, u.email
            FROM users u
            LEFT JOIN classrooms hc ON hc.homeroom_teacher_id = u.id AND hc.academic_period_id = ?
            WHERE u.id NOT IN (?, ?) AND u.is_active = 1 AND u.is_system_superadmin = 0
              AND (hc.id IS NULL OR hc.id IN (
                SELECT cid FROM (
                    SELECT id AS cid FROM classrooms WHERE academic_period_id = ? ORDER BY grade_level, name LIMIT 2
                ) top2
              ))
            ORDER BY u.id
            LIMIT 2
        ");
        $fallbackTeachers->execute([$period['id'], $mudir['id'], $proktor['id'] ?? 0, $period['id']]);
        $otherTeachers = $fallbackTeachers->fetchAll(PDO::FETCH_ASSOC);
        if (count($otherTeachers) < 2) {
            $fallbackAny = $pdo->prepare("SELECT u.id, u.name, u.email FROM users u WHERE u.id NOT IN (?, ?) AND u.is_active = 1 AND u.is_system_superadmin = 0 ORDER BY u.id LIMIT 2");
            $fallbackAny->execute([$mudir['id'], $proktor['id'] ?? 0]);
            $otherTeachers = $fallbackAny->fetchAll(PDO::FETCH_ASSOC);
        }
        $otherTeacher = $otherTeachers[0] ?? null;
        $secondTeacher = $otherTeachers[1] ?? $otherTeacher;

        $subjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        $ekskuls = $pdo->query('SELECT id, name, coordinator_id FROM extracurriculars ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);

        $studentStmt = $pdo->prepare("
            SELECT s.id, s.name, s.nis, se.classroom_id
            FROM student_enrollments se
            JOIN students s ON s.id = se.student_id
            WHERE se.academic_period_id = ? AND se.is_active = 1 AND s.status = 'active'
            ORDER BY s.id
        ");
        $studentStmt->execute([$period['id']]);
        $students = $studentStmt->fetchAll(PDO::FETCH_ASSOC);

        $archivePeriods = $pdo->query('SELECT COUNT(*) FROM academic_periods WHERE is_active = 0')->fetchColumn();

        echo json_encode([
            'ok' => true,
            'school' => $school,
            'period' => $period,
            'mudir' => $mudir,
            'proktor' => $proktor,
            'otherTeacher' => $otherTeacher,
            'secondTeacher' => $secondTeacher,
            'classrooms' => $classrooms,
            'subjects' => $subjects,
            'ekskuls' => $ekskuls,
            'students' => $students,
            'archivePeriodsCount' => (int) $archivePeriods,
        ]);
    `;

    const raw = execFileSync('php', ['-r', phpCode], {
        cwd: repoRoot,
        env: {
            ...process.env,
            RDM_DB_HOST: serverEnv.DB_HOST,
            RDM_DB_PORT: String(serverEnv.DB_PORT),
            RDM_DB_USER: serverEnv.DB_USERNAME,
            RDM_DB_PASS: serverEnv.DB_PASSWORD,
            RDM_DB_NAME: serverEnv.DB_DATABASE,
            RDM_MUDIR_LOGIN: opts.mudirLogin,
            RDM_PROKTOR_LOGIN: opts.proktorLogin,
        },
        encoding: 'utf8',
    });

    const parsed = JSON.parse(raw.trim());
    if (!parsed.ok) {
        throw new Error(parsed.reason);
    }
    return parsed;
}

function waitForHttpReady(url, timeoutMs = 15000) {
    const started = Date.now();
    return new Promise((resolve, reject) => {
        const probe = () => {
            const req = http.get(url, (res) => {
                res.resume();
                resolve();
            });
            req.on('error', () => {
                if (Date.now() - started > timeoutMs) {
                    reject(new Error(`Server Laravel tidak merespons di ${url} dalam ${timeoutMs}ms.`));
                    return;
                }
                setTimeout(probe, 250);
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
            ? [
                  { ...commonArgs, channel: 'chrome' },
                  { ...commonArgs, channel: 'msedge' },
                  commonArgs,
              ]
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

async function setMudirAdminRolesViaUi(e2e, mudirName, desiredSlugs = ['mudir']) {
    await e2e.goto('/administrasi/peran');

    const headers = await e2e.page.locator('table').first().locator('thead th').allInnerTexts();
    const adminCol = headers.findIndex((h) => h.includes('Admin RDM'));
    const proktorCol = headers.findIndex((h) => h.includes('Proktor'));
    const mudirCol = headers.findIndex((h) => h.includes('Mudir') || h.includes('Kepala Madrasah') || h.includes('Kepala Sekolah'));

    if (adminCol === -1 || proktorCol === -1 || mudirCol === -1) {
        throw new Error(`Kolom peran tidak lengkap: ${headers.join(', ')}`);
    }

    const row = e2e.page.locator('tr', { hasText: mudirName }).first();
    const toggle = async (colIdx, shouldCheck) => {
        const cb = row.locator('td').nth(colIdx).locator('input[type="checkbox"]');
        if (shouldCheck) {
            await cb.check();
        } else {
            await cb.uncheck();
        }
    };

    await toggle(adminCol, desiredSlugs.includes('admin'));
    await toggle(proktorCol, desiredSlugs.includes('proktor'));
    await toggle(mudirCol, desiredSlugs.includes('mudir'));

    await Promise.all([
        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
        e2e.page.locator('button[type="submit"]:has-text("Simpan Pengaturan Admin & Peran")').click(),
    ]);
    await e2e.assertToast('berhasil');
}

async function setClassroomHomeroomViaUi(e2e, classroomName, teacherNameOrEmpty) {
    await e2e.goto('/lembaga/kelas');
    const row = e2e.page.locator('tr', { hasText: classroomName }).first();
    const select = row.locator('select[name^="homerooms["]');
    if (teacherNameOrEmpty) {
        const val = await select.locator('option', { hasText: teacherNameOrEmpty }).first().getAttribute('value');
        await select.selectOption(val);
    } else {
        await select.selectOption('');
    }
    await Promise.all([
        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
        e2e.page.locator('button[type="submit"]:has-text("Simpan Pengaturan Rombel")').click(),
    ]);
    await e2e.assertToast('berhasil');
}

async function setSubjectTeacherViaUi(e2e, classroomName, subjectName, teacherNameOrEmpty) {
    await e2e.goto('/guru/mengajar');
    const selectKelas = e2e.page.locator('select[name="kelas"]');
    const kelasVal = await selectKelas.locator('option', { hasText: classroomName }).first().getAttribute('value');
    if ((await selectKelas.inputValue()) !== kelasVal) {
        await Promise.all([
            e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
            selectKelas.selectOption(kelasVal),
        ]);
    }

    const row = e2e.page.locator('tr', { hasText: subjectName }).first();
    const selectTeacher = row.locator('select[name^="teachers["]');
    if (teacherNameOrEmpty) {
        const val = await selectTeacher.locator('option', { hasText: teacherNameOrEmpty }).first().getAttribute('value');
        await selectTeacher.selectOption(val);
    } else {
        await selectTeacher.selectOption('');
    }

    await Promise.all([
        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
        e2e.page.locator('button[type="submit"]:has-text("Simpan Pengampu")').click(),
    ]);
    await e2e.assertToast('berhasil');
}

async function setEkskulCoordinatorViaUi(e2e, ekskulName, teacherNameOrEmpty) {
    await e2e.goto('/rapor/ekstrakurikuler');
    const row = e2e.page.locator('tr', { hasText: ekskulName }).first();
    const select = row.locator('select[name="coordinator_id"]');
    if (teacherNameOrEmpty) {
        const val = await select.locator('option', { hasText: teacherNameOrEmpty }).first().getAttribute('value');
        if ((await select.inputValue()) !== val) {
            await Promise.all([
                e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                select.selectOption(val),
            ]);
            await e2e.assertToast('diperbarui');
        }
    } else if ((await select.inputValue()) !== '') {
        await Promise.all([
            e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
            select.selectOption(''),
        ]);
        await e2e.assertToast('diperbarui');
    }
}

async function selectReportClassroom(e2e, classroomName) {
    const targetOption = e2e.page.locator('select[name="kelas"] option', { hasText: classroomName }).first();
    if ((await targetOption.count()) === 0) {
        const tingkatSelect = e2e.page.locator('select[name="tingkat"]');
        if ((await tingkatSelect.count()) > 0) {
            const tingkatMatch = classroomName.match(/^(VII|VIII|IX)\b/);
            if (tingkatMatch && (await tingkatSelect.inputValue()) !== tingkatMatch[1]) {
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    tingkatSelect.selectOption(tingkatMatch[1]),
                ]);
            }
        }
    }

    const optVal = await e2e.page.locator('select[name="kelas"] option', { hasText: classroomName }).first().getAttribute('value');
    if (!optVal) {
        throw new Error(`Kelas "${classroomName}" tidak ditemukan di dropdown halaman ${e2e.page.url()}`);
    }
    if ((await e2e.page.locator('select[name="kelas"]').inputValue()) !== optVal) {
        await Promise.all([
            e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
            e2e.page.locator('select[name="kelas"]').selectOption(optVal),
        ]);
    }
}

async function unlockSubjectIfNeeded(e2e, classroomName, subjectName) {
    await e2e.goto('/rapor/status-nilai');
    const selectKelas = e2e.page.locator('select[name="kelas"]');
    const kelasVal = await selectKelas.locator('option', { hasText: classroomName }).first().getAttribute('value');
    if (kelasVal && (await selectKelas.inputValue()) !== kelasVal) {
        await Promise.all([
            e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
            selectKelas.selectOption(kelasVal),
        ]);
    }
    const row = e2e.page.locator('tr', { hasText: subjectName }).first();
    const unlockBtn = row.locator('button:has-text("Buka Kunci")');
    if (await unlockBtn.count()) {
        await Promise.all([
            e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
            unlockBtn.click(),
        ]);
        await e2e.assertToast('dibuka');
    }
}

async function assertWorkspaceSwitcherVisible(e2e, expectedVisible) {
    const count = await e2e.page.locator('header form[action*="mode-kerja"]').count();
    if (expectedVisible && count === 0) {
        throw new Error(`Switcher Mode Admin / Mode Guru seharusnya tampil di ${e2e.page.url()}`);
    }
    if (!expectedVisible && count > 0) {
        throw new Error(`Switcher Mode Admin / Mode Guru seharusnya TIDAK tampil di ${e2e.page.url()}`);
    }
}

async function switchWorkspaceMode(e2e, mode) {
    const label = mode === 'admin' ? 'Mode Admin' : 'Mode Guru';
    await Promise.all([
        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
        e2e.page.locator(`header form[action*="mode-kerja"] button:has-text("${label}")`).click(),
    ]);
}

async function main() {
    const opts = parseArgs(process.argv.slice(2));
    const dotenv = readEnvFile();
    const targetDb = opts.db || dotenv.DB_DATABASE || 'rdm_pesantren';
    const baseUrl = `http://127.0.0.1:${opts.port}`;

    const serverEnv = {
        ...process.env,
        APP_URL: baseUrl,
        DB_CONNECTION: dotenv.DB_CONNECTION || 'mariadb',
        DB_HOST: dotenv.DB_HOST || '127.0.0.1',
        DB_PORT: dotenv.DB_PORT || '3306',
        DB_DATABASE: targetDb,
        DB_USERNAME: dotenv.DB_USERNAME || 'root',
        DB_PASSWORD: dotenv.DB_PASSWORD || '',
        MAIL_MAILER: 'log',
        CACHE_STORE: 'database',
        SESSION_DRIVER: 'database',
    };

    const existing = inspectExistingDatabase(serverEnv, opts);
    const mudirUser = existing.mudir;
    const otherTeacher = existing.otherTeacher;
    const secondTeacher = existing.secondTeacher;
    const classroomsWithStudents = existing.classrooms.filter((c) => Number(c.active_students) > 0);
    const primaryClass = classroomsWithStudents[0] || existing.classrooms[0];
    const secondaryClass = classroomsWithStudents[1] || existing.classrooms.find((c) => c.id !== primaryClass?.id);
    const targetSubject = existing.subjects.find((s) => s.code === 'MTK') || existing.subjects[0];
    const targetEkskul = existing.ekskuls[0];
    const primaryStudent = existing.students.find((s) => s.classroom_id === primaryClass?.id) || existing.students[0];

    if (!otherTeacher || !primaryClass || !secondaryClass || !targetSubject || !targetEkskul || !primaryStudent) {
        throw new Error(
            'Data kelas/mapel/ekskul/santri pembanding di database belum lengkap (butuh minimal 2 kelas, 1 mapel, 1 ekskul, 1 guru pembanding, dan 1 santri aktif).',
        );
    }

    const tmpDir = path.join(repoRoot, 'storage/app/e2e-mudir-tmp');
    const fixturesDir = path.join(tmpDir, 'fixtures');
    const downloadsDir = path.join(tmpDir, 'downloads');
    fs.mkdirSync(fixturesDir, { recursive: true });
    fs.mkdirSync(downloadsDir, { recursive: true });

    console.log(`\n\x1b[35m============================================================\x1b[0m`);
    console.log(` RDM Pesantren — E2E Khusus Mudir Multi-Peran (Tanpa Reset DB)`);
    console.log(` Target DB  : ${targetDb} (${existing.school.name})`);
    console.log(` Periode    : ${existing.period.academic_year} (${existing.period.semester})`);
    console.log(` Akun Mudir : ${mudirUser.name} <${mudirUser.email}>`);
    console.log(` Kelas A/B  : ${primaryClass.name} (Binaan) vs ${secondaryClass.name} (Pembanding)`);
    console.log(` Tampilan   : ${opts.headless ? 'Headless' : `Tonton Langsung (slowMo=${opts.slowMo}ms)`}`);
    console.log(`\x1b[35m============================================================\x1b[0m`);

    execFileSync('php', ['artisan', 'view:clear'], { cwd: repoRoot, env: serverEnv, stdio: 'inherit' });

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
        page.setDefaultTimeout(15000);

        e2e = new E2ERunnerContext({
            page,
            context,
            baseUrl,
            fixturesDir,
            downloadsDir,
            showHud: !opts.noHud,
            watchPauseMs: opts.headless || opts.fast ? 0 : opts.santai ? 1500 : 1000,
        });

        await e2e.phase('Persiapan & 6 Kombinasi Alur Mudir (Di Atas DB Lokal Eksisting)', async () => {
            await e2e.step('Persiapan non-destruktif: pastikan kondisi awal Mudir murni & kelas pembanding siap', async () => {
                await e2e.login(opts.proktorLogin, opts.proktorPassword);
                await setMudirAdminRolesViaUi(e2e, mudirUser.name, ['mudir']);
                await setClassroomHomeroomViaUi(e2e, primaryClass.name, '');
                await setClassroomHomeroomViaUi(e2e, secondaryClass.name, '');
                await setClassroomHomeroomViaUi(e2e, primaryClass.name, otherTeacher.name);
                if (secondTeacher && secondTeacher.id !== otherTeacher.id) {
                    await setClassroomHomeroomViaUi(e2e, secondaryClass.name, secondTeacher.name);
                }
                await setSubjectTeacherViaUi(e2e, primaryClass.name, targetSubject.name, otherTeacher.name);
                await setSubjectTeacherViaUi(e2e, secondaryClass.name, targetSubject.name, otherTeacher.name);
                await setEkskulCoordinatorViaUi(e2e, targetEkskul.name, otherTeacher.name);
            });

            await e2e.step('Skenario 1 — Mudir Murni: Monitoring Status Nilai, Leger & Arsip semua kelas, PDF/Admin 403', async () => {
                await e2e.logout();
                await e2e.login(opts.mudirLogin, opts.mudirPassword);
                await assertWorkspaceSwitcherVisible(e2e, false);

                await e2e.page.locator('aside a:has-text("Status Nilai")').first().waitFor({ state: 'visible' });
                await e2e.page.locator('aside a:has-text("Leger & Cetak Rapor")').first().waitFor({ state: 'visible' });
                await e2e.page.locator('aside a:has-text("Arsip Rapor")').first().waitFor({ state: 'visible' });

                await e2e.goto('/rapor/status-nilai');
                if (await e2e.page.locator('button:has-text("Buka Kunci")').count()) {
                    throw new Error('Tombol Buka Kunci tidak boleh muncul bagi Mudir murni!');
                }

                await e2e.goto('/rapor');
                await selectReportClassroom(e2e, primaryClass.name);
                if (await e2e.page.locator('a:has-text("Semua Rapor")').count()) {
                    throw new Error('Tombol Semua Rapor PDF harus tersembunyi bagi Mudir murni!');
                }
                await e2e.downloadAndVerify(() => e2e.page.locator('a:has-text("Legger Excel")').click(), '.xlsx');
                await selectReportClassroom(e2e, secondaryClass.name);
                await e2e.openPrintTabAndVerify(() => e2e.page.locator('a:has-text("Legger PDF")').click(), [secondaryClass.name]);

                if (existing.archivePeriodsCount > 0) {
                    await e2e.goto('/rapor/arsip');
                    await e2e.page.locator('a:has-text("Legger Excel")').waitFor({ state: 'visible' });
                }

                await e2e.expectForbidden(`/rapor/cetak/kelas/${primaryClass.id}/rapor`, 'Mudir Murni');
                await e2e.expectForbidden('/penilaian', 'Mudir Murni');
                await e2e.expectForbidden('/wali-kelas/catatan', 'Mudir Murni');
                await e2e.expectForbidden('/pengguna', 'Mudir Murni');
                await e2e.expectForbidden('/administrasi/backup-restore', 'Mudir Murni');
            });

            await e2e.step('Skenario 2 — Mudir + Guru Mapel: Mengajar, Kirim Nilai & Sidebar Monitoring Pimpinan', async () => {
                await e2e.logout();
                await e2e.login(opts.proktorLogin, opts.proktorPassword);
                await setSubjectTeacherViaUi(e2e, primaryClass.name, targetSubject.name, mudirUser.name);
                await unlockSubjectIfNeeded(e2e, primaryClass.name, targetSubject.name);

                await e2e.logout();
                await e2e.login(opts.mudirLogin, opts.mudirPassword);
                await assertWorkspaceSwitcherVisible(e2e, false);

                await e2e.page.locator('main:has-text("Input Nilai Mapel")').waitFor({ state: 'visible' });
                await e2e.page.locator('main:has-text("Monitoring Pimpinan")').waitFor({ state: 'visible' });
                await e2e.page.locator('aside:has-text("Monitoring Pimpinan")').waitFor({ state: 'visible' });

                await e2e.goto(`/penilaian?mapel=${encodeURIComponent(targetSubject.code)}&kelas=${encodeURIComponent(primaryClass.name)}`);

                // Bobot -> Sumatif -> PAS -> Capaian -> Kirim Nilai
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('a:has-text("Bobot")').first().click(),
                ]);
                await e2e.page.locator('input[name="weight_nh"]').fill('40');
                await e2e.page.locator('input[name="weight_pts"]').fill('20');
                await e2e.page.locator('input[name="weight_pas"]').fill('40');
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('button[type="submit"]:has-text("Simpan")').click(),
                ]);
                await e2e.assertToast('Bobot');

                await e2e.goto(`/penilaian/sumatif?mapel=${encodeURIComponent(targetSubject.code)}&kelas=${encodeURIComponent(primaryClass.name)}`);
                if ((await e2e.page.locator('button[data-sumatif-open-edit]').count()) === 0) {
                    await e2e.page.locator('button[data-sumatif-open-create]').click();
                    const mTambahNh = e2e.page.locator('#modal-tambah-nh');
                    await mTambahNh.waitFor({ state: 'visible' });
                    await mTambahNh.locator('input[name="tp_number"]').fill('1');
                    await mTambahNh.locator('textarea[name="material_summary"]').fill('Evaluasi Pembelajaran Mudir');
                    await mTambahNh.locator('input[data-sumatif-bulk]').fill('88');
                    await Promise.all([
                        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                        mTambahNh.locator('button[type="submit"]:has-text("Simpan")').click(),
                    ]);
                    await e2e.assertToast('TP');
                }
                await e2e.page.locator('tr', { hasText: primaryStudent.name }).locator('input[name^="scores["]').first().fill('91');
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.getByRole('button', { name: 'Simpan Nilai Sumatif', exact: true }).click(),
                ]);
                await e2e.assertToast('disimpan');

                await e2e.goto(`/penilaian/sas?mapel=${encodeURIComponent(targetSubject.code)}&kelas=${encodeURIComponent(primaryClass.name)}`);
                const ptsInputs = e2e.page.locator('input[name^="pts["]');
                const pasInputs = e2e.page.locator('input[name^="pas["]');
                const rowCount = await ptsInputs.count();
                for (let idx = 0; idx < rowCount; idx += 1) {
                    await ptsInputs.nth(idx).fill('86');
                    await pasInputs.nth(idx).fill('89');
                }
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('button[name="action"][value="save"]').last().click(),
                ]);
                await e2e.assertToast('disimpan');

                await e2e.goto(`/penilaian?mapel=${encodeURIComponent(targetSubject.code)}&kelas=${encodeURIComponent(primaryClass.name)}`);
                await e2e.page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
                const mKirim = e2e.page.locator('#modal-kirim-nilai');
                await mKirim.waitFor({ state: 'visible' });
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    mKirim.locator('form[method="POST"] button[type="submit"]').click(),
                ]);
                await e2e.assertToast('Terkirim');

                // Uji klik menu Monitoring Pimpinan langsung dari sidebar Mode Guru
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('aside a:has-text("Status Nilai")').first().click(),
                ]);
                await e2e.assertUrlIncludes('/rapor/status-nilai');

                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('aside a:has-text("Leger Nilai Semua Kelas")').first().click(),
                ]);
                await e2e.assertUrlIncludes('/rapor');
                await selectReportClassroom(e2e, secondaryClass.name);
                await e2e.downloadAndVerify(() => e2e.page.locator('a:has-text("Legger Excel")').click(), '.xlsx');

                await e2e.expectForbidden(`/rapor/cetak/kelas/${primaryClass.id}/rapor`, 'Mudir + Guru Mapel');
                await e2e.expectForbidden('/wali-kelas/catatan', 'Mudir + Guru Mapel');
                await e2e.expectForbidden('/pengguna', 'Mudir + Guru Mapel');
            });

            await e2e.step('Skenario 3 — Mudir + Pembina Ekstrakurikuler (+ Guru Mapel): Kelola Peserta & Nilai Ekskul', async () => {
                await e2e.logout();
                await e2e.login(opts.proktorLogin, opts.proktorPassword);
                await setEkskulCoordinatorViaUi(e2e, targetEkskul.name, mudirUser.name);

                await e2e.logout();
                await e2e.login(opts.mudirLogin, opts.mudirPassword);
                await assertWorkspaceSwitcherVisible(e2e, false);

                const ekskulDetails = e2e.page.locator('aside details', { hasText: 'Ekstrakurikuler' });
                await ekskulDetails.waitFor({ state: 'visible' });
                if ((await ekskulDetails.getAttribute('open')) === null) {
                    await ekskulDetails.locator('> summary').click();
                }
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    ekskulDetails.locator('a', { hasText: targetEkskul.name }).first().click(),
                ]);
                await e2e.assertUrlIncludes('/tugas-tambahan/ekstrakurikuler');

                const mainEkskulTable = e2e.page.locator('main table').first();
                if ((await mainEkskulTable.locator('tr', { hasText: primaryStudent.name }).count()) === 0) {
                    await e2e.page.locator('button:has-text("Tambah Peserta")').click();
                    const modalPeserta = e2e.page.locator('#modal-tambah-peserta-ekskul');
                    await modalPeserta.waitFor({ state: 'visible' });
                    await modalPeserta.locator('tr', { hasText: primaryStudent.name }).locator('input[type="checkbox"]').check();
                    await Promise.all([
                        e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                        modalPeserta.locator('button[type="submit"]:has-text("Daftarkan")').click(),
                    ]);
                    await e2e.assertToast('berhasil');
                }

                const studentRow = mainEkskulTable.locator('tr', { hasText: primaryStudent.name }).first();
                await studentRow.locator('input[name$="[score]"]').fill('150');
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('button[type="submit"]:has-text("Simpan Nilai Ekskul")').click(),
                ]);
                await e2e.assertValidationError();

                const studentRowValid = mainEkskulTable.locator('tr', { hasText: primaryStudent.name }).first();
                await studentRowValid.locator('input[name$="[score]"]').fill('93');
                await studentRowValid.locator('select[name$="[predicate]"]').selectOption('Sangat Baik');
                await studentRowValid.locator('input[name$="[note]"]').fill('Aktif mengikuti kegiatan pembinaan mudir');
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('button[type="submit"]:has-text("Simpan Nilai Ekskul")').click(),
                ]);
                await e2e.assertToast('disimpan');

                await e2e.expectForbidden('/pengguna', 'Mudir + Pembina Ekskul');
                await e2e.expectForbidden(`/rapor/cetak/kelas/${primaryClass.id}/rapor`, 'Mudir + Pembina Ekskul');
            });

            await e2e.step('Skenario 4 — Mudir + Wali Kelas (Rangkap Penuh Non-Admin): Urus Kelas Binaan, Cetak Rapor Binaan & Leger Semua Kelas', async () => {
                await e2e.logout();
                await e2e.login(opts.proktorLogin, opts.proktorPassword);
                await setClassroomHomeroomViaUi(e2e, primaryClass.name, mudirUser.name);

                await e2e.logout();
                await e2e.login(opts.mudirLogin, opts.mudirPassword);
                await assertWorkspaceSwitcherVisible(e2e, false);

                await e2e.page.locator(`main:has-text("Wali Kelas (${primaryClass.name})")`).waitFor({ state: 'visible' });
                await e2e.page.locator('main:has-text("Monitoring Pimpinan")').waitFor({ state: 'visible' });

                // Absensi, Prestasi & Catatan Kelas Binaan
                await e2e.goto('/wali-kelas/absensi-kepribadian');
                const absRow = e2e.page.locator('tr', { hasText: primaryStudent.name }).first();
                await absRow.locator('input[name$="[sick]"]').fill('0');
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
                const stOpt = await mPrest.locator('select[name="student_id"] option', { hasText: primaryStudent.name }).getAttribute('value');
                await mPrest.locator('select[name="student_id"]').selectOption(stOpt);
                await mPrest.locator('select[name="type"]').selectOption('Akademik');
                await mPrest.locator('textarea[name="title"]').fill('Prestasi Uji Mudir Walas');
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    mPrest.locator('form[method="POST"] button[type="submit"]').click(),
                ]);
                const presRow = e2e.page.locator('tr', { hasText: 'Prestasi Uji Mudir Walas' }).first();
                await e2e.confirmDialogAccept(() => presRow.locator('button:has-text("Hapus")').click());
                await e2e.assertToast('dihapus');

                await e2e.goto('/wali-kelas/catatan');
                await e2e.page.locator('tr', { hasText: primaryStudent.name }).locator('textarea[name^="notes["]').fill('Terus pertahankan adab dan capaian belajar.');
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    e2e.page.locator('button[type="submit"][form="form-catatan-walas"]').click(),
                ]);
                await e2e.assertToast('disimpan');

                // Status Nilai: Buka Kunci tersedia bagi Walas, lalu Kirim ulang
                await unlockSubjectIfNeeded(e2e, primaryClass.name, targetSubject.name);
                await e2e.goto(`/penilaian?mapel=${encodeURIComponent(targetSubject.code)}&kelas=${encodeURIComponent(primaryClass.name)}`);
                await e2e.page.getByRole('button', { name: 'Kirim Nilai', exact: true }).click();
                const mKirim = e2e.page.locator('#modal-kirim-nilai');
                await mKirim.waitFor({ state: 'visible' });
                await Promise.all([
                    e2e.page.waitForNavigation({ waitUntil: 'networkidle' }),
                    mKirim.locator('form[method="POST"] button[type="submit"]').click(),
                ]);
                await e2e.assertToast('Terkirim');

                // Cetak Rapor Kelas Binaan (Semua Rapor + PDF Rapor Santri + Legger PDF/Excel -> HARUS BISA!)
                await e2e.goto('/rapor');
                await selectReportClassroom(e2e, primaryClass.name);
                await e2e.page.locator('a:has-text("Semua Rapor")').waitFor({ state: 'visible' });
                await e2e.openPrintTabAndVerify(
                    () => e2e.page.locator('a:has-text("Semua Rapor")').click(),
                    [primaryStudent.name],
                );
                await e2e.openPrintTabAndVerify(
                    () => e2e.page.locator('tr', { hasText: primaryStudent.name }).locator('a', { hasText: 'Rapor' }).first().click(),
                    [primaryStudent.name],
                );

                // Pindah ke Kelas Pembanding (VIII-A): Leger TETAP BISA, tapi tombol PDF Rapor TERSEMBUNYI & rute PDF 403!
                await selectReportClassroom(e2e, secondaryClass.name);
                if (await e2e.page.locator('a:has-text("Semua Rapor")').count()) {
                    throw new Error(`Tombol Semua Rapor kelas lain (${secondaryClass.name}) harus tersembunyi untuk Mudir+Walas!`);
                }
                await e2e.downloadAndVerify(() => e2e.page.locator('a:has-text("Legger Excel")').click(), '.xlsx');
                await e2e.openPrintTabAndVerify(() => e2e.page.locator('a:has-text("Legger PDF")').click(), [secondaryClass.name]);

                if (existing.archivePeriodsCount > 0) {
                    await e2e.goto('/rapor/arsip');
                    await e2e.page.locator('a:has-text("Legger Excel")').waitFor({ state: 'visible' });
                }

                await e2e.expectForbidden(`/rapor/cetak/kelas/${secondaryClass.id}/rapor`, `Mudir+Walas (${primaryClass.name}) ke ${secondaryClass.name}`);
                await e2e.expectForbidden('/pengguna', 'Mudir + Walas + Guru');
                await e2e.expectForbidden('/administrasi/backup-restore', 'Mudir + Walas + Guru');
            });

            await e2e.step('Skenario 5 — Mudir + Admin RDM (+ Akademik): Switch Mode Admin/Guru, Akses Admin & Cetak PDF Lintas Kelas', async () => {
                await e2e.logout();
                await e2e.login(opts.proktorLogin, opts.proktorPassword);
                await setMudirAdminRolesViaUi(e2e, mudirUser.name, ['mudir', 'admin']);

                await e2e.logout();
                await e2e.login(opts.mudirLogin, opts.mudirPassword);
                await assertWorkspaceSwitcherVisible(e2e, true);

                // Mode Admin: bisa akses /pengguna, /akademik, /administrasi/backup-restore & cetak PDF kelas VIII-A
                await e2e.goto('/pengguna');
                await e2e.goto('/akademik');
                await e2e.goto('/administrasi/backup-restore');
                await e2e.goto('/rapor');
                await selectReportClassroom(e2e, secondaryClass.name);
                await e2e.page.locator('a:has-text("Semua Rapor")').waitFor({ state: 'visible' });
                await e2e.openPrintTabAndVerify(() => e2e.page.locator('a:has-text("Semua Rapor")').click(), [secondaryClass.name]);

                // Switch ke Mode Guru -> menu Mapel, Ekskul & Walas VII-A aktif
                await switchWorkspaceMode(e2e, 'guru');
                await e2e.page.locator('main:has-text("Input Nilai Mapel")').waitFor({ state: 'visible' });
                await e2e.page.locator(`main:has-text("Wali Kelas (${primaryClass.name})")`).waitFor({ state: 'visible' });

                // Kembali ke Mode Admin -> ubah peran diri sendiri menjadi Mudir + Proktor / Kepala TU
                await switchWorkspaceMode(e2e, 'admin');
                await setMudirAdminRolesViaUi(e2e, mudirUser.name, ['mudir', 'proktor']);
            });

            await e2e.step('Skenario 6 — Mudir + Proktor / Kepala TU (+ Akademik): Verifikasi Hak Penuh Proktor + Tugas Mengajar/Walas', async () => {
                // Masih login sebagai KH. Mudir Pimpinan (sekarang Mudir + Proktor + Guru + Ekskul + Walas)
                await e2e.goto('/beranda');
                await assertWorkspaceSwitcherVisible(e2e, true);

                await e2e.goto('/rapor/pengaturan-cetak');
                await e2e.goto('/pengguna');
                await e2e.goto('/administrasi/backup-restore');
                await e2e.goto('/rapor');
                await selectReportClassroom(e2e, secondaryClass.name);
                await e2e.page.locator('a:has-text("Semua Rapor")').waitFor({ state: 'visible' });

                await switchWorkspaceMode(e2e, 'guru');
                await e2e.goto(`/penilaian?mapel=${encodeURIComponent(targetSubject.code)}&kelas=${encodeURIComponent(primaryClass.name)}`);
                await e2e.goto('/wali-kelas');
            });

            if (!opts.keepChanges) {
                await e2e.step('Pemulihan non-destruktif: kembalikan KH. Mudir Pimpinan menjadi Mudir murni agar DB lokal tetap rapi', async () => {
                    await e2e.logout();
                    await e2e.login(opts.proktorLogin, opts.proktorPassword);
                    await setMudirAdminRolesViaUi(e2e, mudirUser.name, ['mudir']);
                    await setClassroomHomeroomViaUi(e2e, primaryClass.name, otherTeacher.name);
                    await setSubjectTeacherViaUi(e2e, primaryClass.name, targetSubject.name, otherTeacher.name);
                    await setEkskulCoordinatorViaUi(e2e, targetEkskul.name, otherTeacher.name);
                });
            }
        });

        console.log(`\n\x1b[32m============================================================\x1b[0m`);
        console.log(`\x1b[32m SEMUA ${e2e.passedSteps.length} SKENARIO MUDIR RANGKAP JABATAN LULUS 100%!\x1b[0m`);
        console.log(`\x1b[32m============================================================\x1b[0m\n`);
    } catch (err) {
        console.error(`\n\x1b[31m[E2E MUDIR GAGAL] ${err.message}\x1b[0m`);
        if (e2e?.page) {
            const shotPath = path.join(tmpDir, 'mudir-failure.png');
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
        if (process.exitCode !== 1) {
            fs.rmSync(tmpDir, { recursive: true, force: true });
        }
    }
}

main();
