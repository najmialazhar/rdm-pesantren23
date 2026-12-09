import { test, expect } from '@playwright/test';
import {
    assertNoBrokenUi,
    assertToast,
    attachScreenshot,
    confirmDialogAccept,
    loadQaData,
    loginUi,
    logoutUi,
    openPrintTabAndVerify,
    selectExactOption,
} from '../../helpers/qaContext.mjs';
import {
    createAcademicYearsViaUi,
    ensureSdWorkspaceReady,
    seedStudentsAndEkskulViaUi,
    seedSubjectsRoomsAndTeachersViaUi,
    seedUsersAndRolesViaUi,
    setupSchoolViaUi,
} from '../../helpers/qaFlows.mjs';

test('TC-UI-TA-001: Kenaikan kelas, tinggal kelas, kelulusan (VI/IX/XII) & arsip rapor lintas jenjang', async ({ page }, testInfo) => {
    test.setTimeout(240_000);
    const data = loadQaData();

    for (const slug of ['sd', 'mts', 'sma']) {
        const scenario = data.scenarios[slug];
        const gradGrade = scenario.grades[scenario.grades.length - 1];
        const gradRoom = `${gradGrade} A`;

        await test.step(`[${slug.toUpperCase()}] Siapkan data siswa & rombel jenjang ${scenario.schoolName}`, async () => {
            if (slug === 'sd') {
                await ensureSdWorkspaceReady(page, data, { withGrades: true });
                await logoutUi(page);
                await loginUi(page, scenario.proktor.email, scenario.proktor.pass);
            } else {
                await setupSchoolViaUi(page, scenario);
                await createAcademicYearsViaUi(page, data.academic);
                await seedUsersAndRolesViaUi(page, scenario);
                await seedSubjectsRoomsAndTeachersViaUi(page, scenario, data.subjectGroups);
                await seedStudentsAndEkskulViaUi(page, scenario);
            }
        });

        await test.step(`[${slug.toUpperCase()}] Verifikasi preview naik kelas, tandai 1 tinggal kelas & proses TA baru`, async () => {
            await page.goto('/akademik?tab=tahun-pelajaran', { waitUntil: 'networkidle' });
            const formTransition = page.locator('form[action*="tahun-ajaran-baru"]');
            const formText = await formTransition.innerText();
            for (const expectedText of scenario.previewExpectations) {
                expect(formText).toContain(expectedText);
            }

            await formTransition.locator('select[name="academic_year"]').selectOption(data.academic.nextYear);
            await formTransition.locator('select[name="semester"]').selectOption(data.academic.initialSemester);
            await formTransition.locator('input[name="confirm_academic_year"]').fill(data.academic.nextYear);

            const retainDetails = formTransition.locator('details', { hasText: 'Pengecualian Tinggal Kelas' });
            await retainDetails.locator('> summary').click();
            await retainDetails.locator('label', { hasText: scenario.retainedStudentName }).locator('input[type="checkbox"]').check();

            await confirmDialogAccept(
                page,
                () => formTransition.locator('button[type="submit"]:has-text("Proses & Aktifkan Tahun Ajaran Baru")').click(),
            );
            await assertToast(page, 'berhasil');
        });

        await test.step(`[${slug.toUpperCase()}] Verifikasi kelas baru siswa naik/tinggal kelas, Alumni (Lulus) & Arsip Rapor`, async () => {
            await page.goto('/santri', { waitUntil: 'networkidle' });
            for (const p of scenario.promotionChecks) {
                const row = page.locator('tr', { hasText: p.name }).first();
                await expect(row).toContainText(p.expectedRoom);
            }

            await page.goto('/santri/alumni-mutasi', { waitUntil: 'networkidle' });
            const alumniRow = page.locator('tr', { hasText: scenario.graduatedStudentName }).first();
            await expect(alumniRow).toContainText('Alumni (Lulus)');

            await page.goto('/rapor/arsip', { waitUntil: 'networkidle' });
            if ((await page.locator('select[name="tingkat"]').inputValue()) !== gradGrade) {
                await Promise.all([
                    page.waitForNavigation({ waitUntil: 'networkidle' }),
                    page.locator('select[name="tingkat"]').selectOption(gradGrade),
                ]);
            }
            await selectExactOption(page.locator('select[name="kelas"]'), gradRoom);
            const archiveRow = page.locator('tr', { hasText: scenario.graduatedStudentName }).first();
            const expectedArchiveTexts = slug === 'sd'
                ? [scenario.graduatedStudentName, data.grading.expectedHpaPrimary]
                : [scenario.graduatedStudentName];
            await openPrintTabAndVerify(page, () => archiveRow.locator('a:has-text("Rapor")').click(), expectedArchiveTexts);

            await assertNoBrokenUi(page);
            await attachScreenshot(page, testInfo, `TC-UI-TA-001-${slug}`);
        });
    }
});
