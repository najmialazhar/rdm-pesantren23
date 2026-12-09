import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import zlib from 'node:zlib';
import { expect } from '@playwright/test';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
export const repoRoot = path.resolve(__dirname, '../../..');
export const qaDbPath = path.join(repoRoot, 'storage', 'app', 'qa-playwright.sqlite');
export const snapshotsDir = path.join(repoRoot, 'storage', 'app', 'qa-snapshots');
export const authDir = path.join(repoRoot, 'data', 'qa', '.auth');
export const qaArtifactsDir = path.join(repoRoot, 'storage', 'app', 'qa-artifacts');

export const qaServerEnv = {
    ...process.env,
    APP_ENV: 'local',
    APP_URL: 'http://127.0.0.1:8019',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: qaDbPath,
    DB_URL: '',
    MAIL_MAILER: 'log',
    CACHE_STORE: 'file',
    SESSION_DRIVER: 'file',
    QUEUE_CONNECTION: 'sync',
};

export function loadQaData() {
    const raw = fs.readFileSync(path.join(repoRoot, 'data', 'qa', 'dataQa.json'), 'utf8');
    return JSON.parse(raw);
}

export function snapshotPath(name) {
    fs.mkdirSync(snapshotsDir, { recursive: true });
    return path.join(snapshotsDir, `${name}.sqlite`);
}

function removeSqliteSidecars(dbFile) {
    for (const suffix of ['-wal', '-shm', '-journal']) {
        fs.rmSync(`${dbFile}${suffix}`, { force: true });
    }
}

export function saveDbSnapshot(name) {
    const dest = snapshotPath(name);
    fs.copyFileSync(qaDbPath, dest);
    return dest;
}

export function restoreDbSnapshot(name) {
    const src = snapshotPath(name);
    if (!fs.existsSync(src)) {
        return false;
    }
    removeSqliteSidecars(qaDbPath);
    fs.copyFileSync(src, qaDbPath);
    return true;
}

export function resetToBlankDb() {
    fs.mkdirSync(path.dirname(qaDbPath), { recursive: true });
    if (fs.existsSync(snapshotPath('blank'))) {
        restoreDbSnapshot('blank');
        return;
    }
    removeSqliteSidecars(qaDbPath);
    fs.writeFileSync(qaDbPath, '');
    execFileSync('php', ['artisan', 'migrate:fresh', '--force'], {
        cwd: repoRoot,
        env: qaServerEnv,
        stdio: 'pipe',
    });
    saveDbSnapshot('blank');
}

export function writeTestPng(filePath = path.join(qaArtifactsDir, 'logo-qa.png'), [r, g, b] = [0, 84, 44]) {
    const width = 64;
    const height = 64;
    const signature = Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]);
    const crcTable = new Uint32Array(256);
    for (let n = 0; n < 256; n += 1) {
        let c = n;
        for (let k = 0; k < 8; k += 1) {
            c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
        }
        crcTable[n] = c >>> 0;
    }
    const crc32 = (buf) => {
        let c = 0xffffffff;
        for (let i = 0; i < buf.length; i += 1) {
            c = crcTable[(c ^ buf[i]) & 0xff] ^ (c >>> 8);
        }
        return (c ^ 0xffffffff) >>> 0;
    };
    const chunk = (type, data) => {
        const len = Buffer.alloc(4);
        len.writeUInt32BE(data.length, 0);
        const typeBuf = Buffer.from(type, 'ascii');
        const crc = Buffer.alloc(4);
        crc.writeUInt32BE(crc32(Buffer.concat([typeBuf, data])), 0);
        return Buffer.concat([len, typeBuf, data, crc]);
    };
    const ihdr = Buffer.alloc(13);
    ihdr.writeUInt32BE(width, 0);
    ihdr.writeUInt32BE(height, 4);
    ihdr[8] = 8;
    ihdr[9] = 6;
    const rawRows = [];
    for (let y = 0; y < height; y += 1) {
        const row = Buffer.alloc(1 + width * 4);
        for (let x = 0; x < width; x += 1) {
            const border = x < 4 || x >= width - 4 || y < 4 || y >= height - 4;
            const offset = 1 + x * 4;
            row[offset] = border ? 252 : r;
            row[offset + 1] = border ? 209 : g;
            row[offset + 2] = border ? 100 : b;
            row[offset + 3] = 255;
        }
        rawRows.push(row);
    }
    const idat = zlib.deflateSync(Buffer.concat(rawRows));
    const png = Buffer.concat([signature, chunk('IHDR', ihdr), chunk('IDAT', idat), chunk('IEND', Buffer.alloc(0))]);
    fs.mkdirSync(path.dirname(filePath), { recursive: true });
    fs.writeFileSync(filePath, png);
    return filePath;
}

export function writeTestCsv(filePath, headers, rows) {
    const escapeCell = (val) => {
        const text = String(val ?? '');
        if (/[",\n\r]/.test(text)) {
            return `"${text.replace(/"/g, '""')}"`;
        }
        return text;
    };
    const lines = [headers.map(escapeCell).join(','), ...rows.map((r) => r.map(escapeCell).join(','))];
    fs.mkdirSync(path.dirname(filePath), { recursive: true });
    fs.writeFileSync(filePath, `${lines.join('\r\n')}\r\n`, 'utf8');
    return filePath;
}

export function writeInvalidTextFile(filePath = path.join(qaArtifactsDir, 'invalid.txt'), content = 'bukan file valid') {
    fs.mkdirSync(path.dirname(filePath), { recursive: true });
    fs.writeFileSync(filePath, content, 'utf8');
    return filePath;
}

export async function attachScreenshot(page, testInfo, label = 'Screenshot') {
    const buffer = await page.screenshot({ fullPage: true });
    await testInfo.attach(label, { body: buffer, contentType: 'image/png' });
}

export async function loginUi(page, identity, password) {
    await page.goto('/masuk', { waitUntil: 'networkidle' });
    if (!page.url().includes('/masuk')) {
        await logoutUi(page);
        await page.goto('/masuk', { waitUntil: 'networkidle' });
    }
    await page.locator('input[name="login"]').fill(identity);
    await page.locator('input[name="password"]').fill(password);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.locator('button[type="submit"]:has-text("Masuk")').click(),
    ]);
}

export async function ensureAdminSession(page, proktor) {
    await page.goto('/beranda', { waitUntil: 'networkidle' });
    if (page.url().includes('/masuk')) {
        await loginUi(page, proktor.email, proktor.pass);
    }
}

export async function logoutUi(page) {
    const summary = page.locator('header details.dropdown > summary');
    if ((await summary.count()) > 0) {
        await summary.click();
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}),
            page.locator('header details.dropdown button:has-text("Keluar")').click(),
        ]);
        await page.waitForLoadState('networkidle');
        return;
    }
    await page.context().clearCookies();
}

export async function assertToast(page, expectedText) {
    await expect(page.locator('body')).toContainText(expectedText, { ignoreCase: true, timeout: 8000 });
}

export async function assertValidationError(page, expectedText = '') {
    const errLocator = page.locator('[data-rdm-toast-item][data-toast-variant="error"], .text-error, .alert-error').first();
    await errLocator.waitFor({ state: 'visible', timeout: 8000 });
    if (expectedText) {
        await expect(page.locator('body')).toContainText(expectedText, { ignoreCase: true });
    }
}

export async function assertNoBrokenUi(targetPage) {
    const contentType = await targetPage.evaluate(() => document.contentType || 'text/html');
    if (!contentType.includes('html')) {
        return;
    }
    const check = await targetPage.evaluate(() => {
        const bodyText = document.body?.innerText || '';
        const hasUndefinedRoute = bodyText.includes('The route undefined could not be found');
        const brokenImgs = Array.from(document.querySelectorAll('img'))
            .filter((img) => {
                const style = window.getComputedStyle(img);
                const hiddenParent = img.closest('[hidden], dialog:not([open]), [x-cloak], [style*="display: none"]');
                if (style.display === 'none' || style.visibility === 'hidden' || hiddenParent) {
                    return false;
                }
                return !img.complete || img.naturalWidth === 0;
            })
            .map((img) => img.getAttribute('src') || '(no-src)');
        return { hasUndefinedRoute, brokenImgs };
    });
    expect(check.hasUndefinedRoute, 'Teks route undefined tidak boleh muncul').toBe(false);
    expect(check.brokenImgs, `Gambar rusak: ${check.brokenImgs.join(', ')}`).toEqual([]);
}

export async function confirmDialogAccept(page, triggerFn) {
    await triggerFn();
    const dialog = page.locator('#rdm-confirm-dialog');
    await dialog.waitFor({ state: 'visible', timeout: 6000 });
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}),
        page.locator('#rdm-confirm-dialog [data-confirm-accept]').click(),
    ]);
    await page.waitForLoadState('networkidle');
}

export async function openDropdownAndClick(page, popoverId, itemText) {
    const trigger = page.locator(`button[popovertarget="${popoverId}"]`);
    const menu = page.locator(`#${popoverId}`);
    const isOpen = await menu.evaluate((el) => el.matches(':popover-open')).catch(() => false);
    if (!isOpen) {
        await trigger.click();
    }
    const item = menu.getByText(itemText, { exact: true });
    await item.waitFor({ state: 'visible', timeout: 5000 });
    await item.click();
}

export async function selectExactOption(selectLocator, exactLabel) {
    const targetVal = await selectLocator.locator('option').evaluateAll((opts, wanted) => {
        const match = opts.find((o) => {
            const txt = (o.textContent || '').trim();
            return txt === wanted || txt.startsWith(`${wanted} (`) || txt.startsWith(`${wanted}(`);
        });
        return match ? match.value : '';
    }, exactLabel);
    if (!targetVal) {
        throw new Error(`Opsi persis "${exactLabel}" tidak ditemukan.`);
    }
    await selectLocator.selectOption(targetVal);
}

export async function selectOptionContaining(selectLocator, snippet) {
    const targetVal = await selectLocator.locator('option').evaluateAll((opts, q) => {
        const match = opts.find((o) => (o.textContent || '').toLowerCase().includes(q.toLowerCase()));
        return match ? match.value : '';
    }, snippet);
    if (!targetVal) {
        throw new Error(`Opsi mengandung "${snippet}" tidak ditemukan.`);
    }
    await selectLocator.selectOption(targetVal);
}

export async function downloadAndVerify(page, triggerFn, expectedExt) {
    const [download] = await Promise.all([
        page.waitForEvent('download', { timeout: 25000 }),
        triggerFn(),
    ]);
    const suggested = download.suggestedFilename();
    expect(suggested.toLowerCase()).toContain(expectedExt.toLowerCase());
    fs.mkdirSync(qaArtifactsDir, { recursive: true });
    const savePath = path.join(qaArtifactsDir, `${Date.now()}-${suggested}`);
    await download.saveAs(savePath);
    expect(fs.statSync(savePath).size).toBeGreaterThan(20);
    return { path: savePath, filename: suggested };
}

export async function openPrintTabAndVerify(page, triggerFn, expectedTexts = []) {
    const [popup] = await Promise.all([
        page.context().waitForEvent('page', { timeout: 20000 }),
        triggerFn(),
    ]);
    await popup.waitForLoadState('networkidle');
    const bodyText = await popup.locator('body').innerText();
    for (const txt of expectedTexts) {
        expect(bodyText.toLowerCase()).toContain(String(txt).toLowerCase());
    }
    await popup.close();
}

export async function expectForbidden(page, targetUrl) {
    const response = await page.goto(targetUrl, { waitUntil: 'domcontentloaded' });
    expect(response?.status()).toBe(403);
}
