import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { defineConfig, devices } from '@playwright/test';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const qaDbPath = path.join(__dirname, 'storage', 'app', 'qa-playwright.sqlite');

const qaServerEnv = {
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

if (!fs.existsSync(qaDbPath) || fs.statSync(qaDbPath).size === 0) {
    fs.mkdirSync(path.dirname(qaDbPath), { recursive: true });
    fs.writeFileSync(qaDbPath, '');
    execFileSync('php', ['artisan', 'migrate', '--force'], {
        cwd: __dirname,
        env: qaServerEnv,
        stdio: 'pipe',
    });
}

export default defineConfig({
    testDir: './tests/UI',
    fullyParallel: false,
    workers: 1,
    timeout: 120_000,
    expect: {
        timeout: 10_000,
    },
    retries: process.env.CI ? 1 : 0,
    reporter: [
        ['list'],
        ['html', { open: 'never' }],
    ],
    globalSetup: './tests/UI/_support/globalSetup.js',
    use: {
        baseURL: 'http://127.0.0.1:8019',
        storageState: 'data/qa/.auth/admin.json',
        video: 'on',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        acceptDownloads: true,
    },
    projects: [
        {
            name: 'chromium',
            use: {
                ...devices['Desktop Chrome'],
                channel: 'chrome',
                viewport: { width: 1366, height: 820 },
            },
        },
    ],
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8019 --no-reload',
        url: 'http://127.0.0.1:8019',
        reuseExistingServer: !process.env.CI,
        timeout: 30_000,
        env: qaServerEnv,
    },
});
