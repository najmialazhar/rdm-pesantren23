import fs from 'node:fs';
import path from 'node:path';
import { chromium } from '@playwright/test';
import {
    authDir,
    loadQaData,
    resetToBlankDb,
    restoreDbSnapshot,
    saveDbSnapshot,
    snapshotPath,
    writeTestPng,
} from '../helpers/qaContext.mjs';

export default async function globalSetup(config) {
    const data = loadQaData();
    const baseURL = config.projects[0]?.use?.baseURL || data.baseUrl;
    const adminAuthPath = path.join(authDir, 'admin.json');

    fs.mkdirSync(authDir, { recursive: true });

    if (fs.existsSync(snapshotPath('sd-base')) && fs.existsSync(adminAuthPath)) {
        restoreDbSnapshot('sd-base');
        return;
    }

    // Inisialisasi DB kosong & jalankan /setup UI asli untuk jenjang baseline (SD)
    resetToBlankDb();
    const sd = data.scenarios.sd;
    const logoPng = writeTestPng();

    const browser = await chromium.launch({ channel: 'chrome', headless: true });
    try {
        const context = await browser.newContext({ baseURL });
        const page = await context.newPage();

        await page.goto('/setup', { waitUntil: 'networkidle' });
        await page.locator('input[name="name"]').fill(sd.schoolName);
        await page.locator('select[name="school_type"]').selectOption(sd.slug);
        await page.locator('input[name="npsn"]').fill(`20200${sd.num}01`);
        await page.locator('input[name="address"]').fill(`Jl. Pendidikan Raya No. ${sd.num}, Bandung`);
        await page.locator('input[name="app_logo_file"]').setInputFiles(logoPng);
        await page.locator('input[name="admin_name"]').fill(sd.proktor.name);
        await page.locator('input[name="admin_email"]').fill(sd.proktor.email);
        await page.locator('input[name="admin_password"]').fill(sd.proktor.pass);
        await page.locator('input[name="admin_password_confirmation"]').fill(sd.proktor.pass);

        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]').click(),
        ]);

        // Set kata sandi bawaan & data pimpinan pada /lembaga/profil via UI
        await page.goto('/lembaga/profil', { waitUntil: 'networkidle' });
        await page.locator('input[name="mudir"]').fill(`Drs. Pimpinan ${sd.schoolName}`);
        await page.locator('input[name="mudir_nip"]').fill(`19750101200501100${sd.num}`);
        await page.locator('input[name="default_user_password"]').fill(sd.defaultUserPass);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'networkidle' }),
            page.locator('button[type="submit"]:has-text("Simpan Profil")').click(),
        ]);

        await context.storageState({ path: adminAuthPath });
        saveDbSnapshot('sd-base');
    } finally {
        await browser.close();
    }
}
