<?php

use App\Modules\Academic\Http\Controllers\ActivateAcademicPeriodController;
use App\Modules\Academic\Http\Controllers\ActivateSelectedAcademicPeriodController;
use App\Modules\Academic\Http\Controllers\DeleteClassroomController;
use App\Modules\Academic\Http\Controllers\DeleteCurriculumController;
use App\Modules\Academic\Http\Controllers\DeleteMasterAcademicYearController;
use App\Modules\Academic\Http\Controllers\DeleteSubjectController;
use App\Modules\Academic\Http\Controllers\DeleteSubjectGroupController;
use App\Modules\Academic\Http\Controllers\DownloadSubjectTemplateController;
use App\Modules\Academic\Http\Controllers\EditClassroomController;
use App\Modules\Academic\Http\Controllers\EditCurriculumController;
use App\Modules\Academic\Http\Controllers\EditSubjectController;
use App\Modules\Academic\Http\Controllers\EditSubjectGroupController;
use App\Modules\Academic\Http\Controllers\ExportSubjectsController;
use App\Modules\Academic\Http\Controllers\ImportSubjectsController;
use App\Modules\Academic\Http\Controllers\SaveAcademicPeriodController;
use App\Modules\Academic\Http\Controllers\SaveClassroomHomeroomsController;
use App\Modules\Academic\Http\Controllers\SaveTeachingAssignmentsController;
use App\Modules\Academic\Http\Controllers\ShowAcademicController;
use App\Modules\Academic\Http\Controllers\ShowClassroomsController;
use App\Modules\Academic\Http\Controllers\ShowPublicMediaController;
use App\Modules\Academic\Http\Controllers\ShowSchoolProfileController;
use App\Modules\Academic\Http\Controllers\ShowSubjectsController;
use App\Modules\Academic\Http\Controllers\ShowTeachingAssignmentsController;
use App\Modules\Academic\Http\Controllers\StoreClassroomController;
use App\Modules\Academic\Http\Controllers\StoreCurriculumController;
use App\Modules\Academic\Http\Controllers\StoreMasterAcademicYearController;
use App\Modules\Academic\Http\Controllers\StoreSubjectController;
use App\Modules\Academic\Http\Controllers\StoreSubjectGroupController;
use App\Modules\Academic\Http\Controllers\SwitchAcademicSemesterController;
use App\Modules\Academic\Http\Controllers\TransitionAcademicYearController;
use App\Modules\Academic\Http\Controllers\UpdateClassroomController;
use App\Modules\Academic\Http\Controllers\UpdateCurriculumController;
use App\Modules\Academic\Http\Controllers\UpdatePrintSettingsController;
use App\Modules\Academic\Http\Controllers\UpdateSchoolProfileController;
use App\Modules\Academic\Http\Controllers\UpdateSubjectController;
use App\Modules\Academic\Http\Controllers\UpdateSubjectGroupController;
use App\Modules\AccessControl\Http\Controllers\CreateBackupController;
use App\Modules\AccessControl\Http\Controllers\DeleteUserController;
use App\Modules\AccessControl\Http\Controllers\DownloadBackupController;
use App\Modules\AccessControl\Http\Controllers\DownloadUserTemplateController;
use App\Modules\AccessControl\Http\Controllers\EditUserController;
use App\Modules\AccessControl\Http\Controllers\ExportUsersController;
use App\Modules\AccessControl\Http\Controllers\ImportUsersController;
use App\Modules\AccessControl\Http\Controllers\LoginController;
use App\Modules\AccessControl\Http\Controllers\LogoutController;
use App\Modules\AccessControl\Http\Controllers\ResetPasswordController;
use App\Modules\AccessControl\Http\Controllers\RestoreBackupController;
use App\Modules\AccessControl\Http\Controllers\RevealUserPasswordController;
use App\Modules\AccessControl\Http\Controllers\SaveAdministrativeRolesController;
use App\Modules\AccessControl\Http\Controllers\SendPasswordResetLinkController;
use App\Modules\AccessControl\Http\Controllers\ShowBackupRestoreController;
use App\Modules\AccessControl\Http\Controllers\ShowChangePasswordController;
use App\Modules\AccessControl\Http\Controllers\ShowDashboardController;
use App\Modules\AccessControl\Http\Controllers\ShowForgotPasswordController;
use App\Modules\AccessControl\Http\Controllers\ShowLandingController;
use App\Modules\AccessControl\Http\Controllers\ShowLoginController;
use App\Modules\AccessControl\Http\Controllers\ShowReleaseNotesController;
use App\Modules\AccessControl\Http\Controllers\ShowResetPasswordController;
use App\Modules\AccessControl\Http\Controllers\ShowRolesController;
use App\Modules\AccessControl\Http\Controllers\ShowSetupController;
use App\Modules\AccessControl\Http\Controllers\ShowUserDetailController;
use App\Modules\AccessControl\Http\Controllers\ShowUsersController;
use App\Modules\AccessControl\Http\Controllers\StoreInitialSetupController;
use App\Modules\AccessControl\Http\Controllers\StoreUserController;
use App\Modules\AccessControl\Http\Controllers\SwitchWorkspaceModeController;
use App\Modules\AccessControl\Http\Controllers\ToggleUserStatusController;
use App\Modules\AccessControl\Http\Controllers\UpdateOwnPasswordController;
use App\Modules\AccessControl\Http\Controllers\UpdateUserController;
use App\Modules\Grading\Http\Controllers\CancelAssignmentSubmissionController;
use App\Modules\Grading\Http\Controllers\DeleteRdmTemplateController;
use App\Modules\Grading\Http\Controllers\DeleteSumatifAssessmentController;
use App\Modules\Grading\Http\Controllers\ExportRdmTemplateController;
use App\Modules\Grading\Http\Controllers\ExportSasExcelController;
use App\Modules\Grading\Http\Controllers\ExportSumatifExcelController;
use App\Modules\Grading\Http\Controllers\ImportSumatifScoresController;
use App\Modules\Grading\Http\Controllers\ImportTermExamScoresController;
use App\Modules\Grading\Http\Controllers\SaveCompetencyDescriptionsController;
use App\Modules\Grading\Http\Controllers\SaveSumatifScoresController;
use App\Modules\Grading\Http\Controllers\SaveTermExamScoresController;
use App\Modules\Grading\Http\Controllers\ShowGradingController;
use App\Modules\Grading\Http\Controllers\ShowGradingSasController;
use App\Modules\Grading\Http\Controllers\ShowGradingStatusController;
use App\Modules\Grading\Http\Controllers\ShowGradingSumatifController;
use App\Modules\Grading\Http\Controllers\ShowGradingWeightsController;
use App\Modules\Grading\Http\Controllers\StoreSumatifAssessmentController;
use App\Modules\Grading\Http\Controllers\SubmitAssignmentScoresController;
use App\Modules\Grading\Http\Controllers\UnlockAssignmentScoresController;
use App\Modules\Grading\Http\Controllers\UpdateAssignmentWeightsController;
use App\Modules\Grading\Http\Controllers\UpdateSumatifAssessmentController;
use App\Modules\Grading\Http\Controllers\UploadRdmTemplateController;
use App\Modules\Homeroom\Http\Controllers\DeleteExtracurricularController;
use App\Modules\Homeroom\Http\Controllers\DeleteStudentAchievementController;
use App\Modules\Homeroom\Http\Controllers\EditExtracurricularController;
use App\Modules\Homeroom\Http\Controllers\EditHomeroomStudentController;
use App\Modules\Homeroom\Http\Controllers\EnrollExtracurricularStudentController;
use App\Modules\Homeroom\Http\Controllers\RemoveExtracurricularStudentController;
use App\Modules\Homeroom\Http\Controllers\SaveAttendancesAndPersonalitiesController;
use App\Modules\Homeroom\Http\Controllers\SaveExtracurricularScoresController;
use App\Modules\Homeroom\Http\Controllers\SaveHomeroomNotesController;
use App\Modules\Homeroom\Http\Controllers\ShowExtracurricularDutyController;
use App\Modules\Homeroom\Http\Controllers\ShowExtracurricularsController;
use App\Modules\Homeroom\Http\Controllers\ShowHomeroomAchievementsController;
use App\Modules\Homeroom\Http\Controllers\ShowHomeroomAttendanceController;
use App\Modules\Homeroom\Http\Controllers\ShowHomeroomController;
use App\Modules\Homeroom\Http\Controllers\ShowHomeroomNotesController;
use App\Modules\Homeroom\Http\Controllers\ShowHomeroomStudentsController;
use App\Modules\Homeroom\Http\Controllers\StoreExtracurricularController;
use App\Modules\Homeroom\Http\Controllers\StoreStudentAchievementController;
use App\Modules\Homeroom\Http\Controllers\UpdateExtracurricularController;
use App\Modules\Homeroom\Http\Controllers\UpdateHomeroomStudentController;
use App\Modules\ReportCards\Http\Controllers\ExportClassroomLedgerExcelController;
use App\Modules\ReportCards\Http\Controllers\ExportReportCardRankingsExcelController;
use App\Modules\ReportCards\Http\Controllers\PrintBatchReportCardsController;
use App\Modules\ReportCards\Http\Controllers\PrintClassroomBiodataController;
use App\Modules\ReportCards\Http\Controllers\PrintClassroomCoversController;
use App\Modules\ReportCards\Http\Controllers\PrintClassroomLedgerController;
use App\Modules\ReportCards\Http\Controllers\PrintClassroomScoresController;
use App\Modules\ReportCards\Http\Controllers\PrintReportCardRankingsController;
use App\Modules\ReportCards\Http\Controllers\PrintStudentAttachmentController;
use App\Modules\ReportCards\Http\Controllers\PrintStudentRecapController;
use App\Modules\ReportCards\Http\Controllers\PrintStudentReportCardController;
use App\Modules\ReportCards\Http\Controllers\ShowReportCardArchiveController;
use App\Modules\ReportCards\Http\Controllers\ShowReportCardRankingsController;
use App\Modules\ReportCards\Http\Controllers\ShowReportCardsController;
use App\Modules\ReportCards\Http\Controllers\ShowReportSettingsController;
use App\Modules\Students\Http\Controllers\DeleteStudentController;
use App\Modules\Students\Http\Controllers\DownloadStudentTemplateController;
use App\Modules\Students\Http\Controllers\EditStudentController;
use App\Modules\Students\Http\Controllers\ExportStudentsController;
use App\Modules\Students\Http\Controllers\ImportStudentsController;
use App\Modules\Students\Http\Controllers\RecordStudentMutationController;
use App\Modules\Students\Http\Controllers\ShowAlumniMutationsController;
use App\Modules\Students\Http\Controllers\ShowStudentDetailController;
use App\Modules\Students\Http\Controllers\ShowStudentPromotionsController;
use App\Modules\Students\Http\Controllers\ShowStudentsController;
use App\Modules\Students\Http\Controllers\ShowStudentTransfersController;
use App\Modules\Students\Http\Controllers\StoreStudentController;
use App\Modules\Students\Http\Controllers\TransferStudentController;
use App\Modules\Students\Http\Controllers\UpdateStudentController;
use Illuminate\Support\Facades\Route;

Route::get('/', ShowLandingController::class)->name('landing');
Route::get('/media/{path}', ShowPublicMediaController::class)
    ->where('path', '(?:app-logos|print-logos)/[A-Za-z0-9._-]+')
    ->name('public.media');

Route::middleware('guest')->group(function (): void {
    Route::get('/setup', ShowSetupController::class)->name('setup.index');
    Route::post('/setup', StoreInitialSetupController::class)->name('setup.store');

    Route::get('/masuk', ShowLoginController::class)->name('login');
    Route::post('/masuk', LoginController::class)->name('login.store');

    Route::get('/lupa-password', ShowForgotPasswordController::class)->name('password.request');
    Route::post('/lupa-password', SendPasswordResetLinkController::class)->name('password.email');

    Route::get('/reset-password/{token}', ShowResetPasswordController::class)->name('password.reset');
    Route::post('/reset-password', ResetPasswordController::class)->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/beranda', ShowDashboardController::class)->name('dashboard');
    Route::get('/profil/kata-sandi', ShowChangePasswordController::class)->name('profile.password.edit');
    Route::put('/profil/kata-sandi', UpdateOwnPasswordController::class)->name('profile.password.update');
    Route::get('/catatan-rilis', ShowReleaseNotesController::class)->name('release-notes.index');
    Route::post('/mode-kerja', SwitchWorkspaceModeController::class)->name('workspace-mode.store');
    Route::post('/keluar', LogoutController::class)->name('logout');

    // Lembaga & Guru
    Route::get('/lembaga/profil', ShowSchoolProfileController::class)
        ->middleware('can:academic.settings.manage')
        ->name('academic.school');
    Route::put('/lembaga/profil', UpdateSchoolProfileController::class)
        ->middleware('can:academic.settings.manage')
        ->name('academic.school.update');
    Route::get('/akademik', ShowAcademicController::class)
        ->middleware('can:academic.settings.manage')
        ->name('academic.index');
    Route::post('/akademik/periode', SaveAcademicPeriodController::class)
        ->middleware('can:academic.settings.manage')
        ->name('academic.periods.store');
    Route::post('/akademik/periode/ganti-semester', SwitchAcademicSemesterController::class)
        ->middleware('can:academic.settings.manage')
        ->name('academic.periods.switch-semester');
    Route::post('/akademik/periode/{period}/aktifkan', ActivateAcademicPeriodController::class)
        ->middleware('can:academic.settings.manage')
        ->name('academic.periods.activate');
    Route::post('/akademik/periode/aktifkan-pilihan', ActivateSelectedAcademicPeriodController::class)
        ->middleware('can:academic.settings.manage')
        ->name('academic.periods.activate-selection');
    Route::post('/akademik/tahun-pelajaran', StoreMasterAcademicYearController::class)
        ->middleware('can:academic.settings.manage')
        ->name('academic.periods.master.store');
    Route::delete('/akademik/tahun-pelajaran/{period}', DeleteMasterAcademicYearController::class)
        ->middleware('can:academic.settings.manage')
        ->name('academic.periods.master.destroy');
    Route::post('/akademik/tahun-ajaran-baru', TransitionAcademicYearController::class)
        ->middleware('can:academic.settings.manage')
        ->name('academic.periods.transition');
    Route::post('/lembaga/kurikulum', StoreCurriculumController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.curriculums.store');
    Route::get('/lembaga/kurikulum/{curriculum}/edit', EditCurriculumController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.curriculums.edit');
    Route::put('/lembaga/kurikulum/{curriculum}', UpdateCurriculumController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.curriculums.update');
    Route::delete('/lembaga/kurikulum/{curriculum}', DeleteCurriculumController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.curriculums.destroy');
    Route::get('/lembaga/mapel', ShowSubjectsController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subjects');
    Route::get('/lembaga/mapel/template-excel', DownloadSubjectTemplateController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subjects.template');
    Route::get('/lembaga/mapel/export-excel', ExportSubjectsController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subjects.export');
    Route::post('/lembaga/mapel/import-excel', ImportSubjectsController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subjects.import');
    Route::post('/lembaga/mapel', StoreSubjectController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subjects.store');
    Route::get('/lembaga/mapel/{subject}/edit', EditSubjectController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subjects.edit');
    Route::put('/lembaga/mapel/{subject}', UpdateSubjectController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subjects.update');
    Route::delete('/lembaga/mapel/{subject}', DeleteSubjectController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subjects.destroy');
    Route::post('/lembaga/kelompok-mapel', StoreSubjectGroupController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subject-groups.store');
    Route::get('/lembaga/kelompok-mapel/{subjectGroup}/edit', EditSubjectGroupController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subject-groups.edit');
    Route::put('/lembaga/kelompok-mapel/{subjectGroup}', UpdateSubjectGroupController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subject-groups.update');
    Route::delete('/lembaga/kelompok-mapel/{subjectGroup}', DeleteSubjectGroupController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.subject-groups.destroy');
    Route::get('/lembaga/kelas', ShowClassroomsController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.classrooms');
    Route::post('/lembaga/kelas', StoreClassroomController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.classrooms.store');
    Route::put('/lembaga/kelas/wali', SaveClassroomHomeroomsController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.classrooms.homerooms.update');
    Route::get('/lembaga/kelas/{classroom}/edit', EditClassroomController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.classrooms.edit');
    Route::put('/lembaga/kelas/{classroom}', UpdateClassroomController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.classrooms.update');
    Route::delete('/lembaga/kelas/{classroom}', DeleteClassroomController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.classrooms.destroy');
    Route::get('/guru/mengajar', ShowTeachingAssignmentsController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.assignments');
    Route::put('/guru/mengajar', SaveTeachingAssignmentsController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('academic.assignments.update');

    // Santri
    Route::get('/santri', ShowStudentsController::class)
        ->middleware('can:students.records.manage')
        ->name('students.index');
    Route::get('/santri/template-excel', DownloadStudentTemplateController::class)
        ->middleware('can:students.records.manage')
        ->name('students.template');
    Route::get('/santri/export-excel', ExportStudentsController::class)
        ->middleware('can:students.records.manage')
        ->name('students.export');
    Route::post('/santri/import-excel', ImportStudentsController::class)
        ->middleware('can:students.records.manage')
        ->name('students.import');
    Route::post('/santri', StoreStudentController::class)
        ->middleware('can:students.records.manage')
        ->name('students.store');
    Route::get('/santri/pindah-kelas', ShowStudentTransfersController::class)
        ->middleware('can:students.records.manage')
        ->name('students.transfers');
    Route::post('/santri/pindah-kelas', TransferStudentController::class)
        ->middleware('can:students.records.manage')
        ->name('students.transfers.store');
    Route::get('/santri/naik-kelas', ShowStudentPromotionsController::class)
        ->middleware('can:academic.settings.manage')
        ->name('students.promotions');
    Route::get('/santri/alumni-mutasi', ShowAlumniMutationsController::class)
        ->middleware('can:students.records.manage')
        ->name('students.alumni');
    Route::post('/santri/alumni-mutasi', RecordStudentMutationController::class)
        ->middleware('can:students.records.manage')
        ->name('students.alumni.store');
    Route::get('/santri/{student}/edit', EditStudentController::class)
        ->middleware('can:students.records.manage')
        ->name('students.edit');
    Route::get('/santri/{student}', ShowStudentDetailController::class)
        ->middleware('can:students.records.manage')
        ->name('students.show');
    Route::put('/santri/{student}', UpdateStudentController::class)
        ->middleware('can:students.records.manage')
        ->name('students.update');
    Route::delete('/santri/{student}', DeleteStudentController::class)
        ->middleware('can:students.records.manage')
        ->name('students.destroy');

    // Penilaian Guru Pengampu (Beranda, Bobot, Penilaian, Sumatif, PAS/SAS)
    Route::get('/penilaian', ShowGradingController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.index');
    Route::get('/penilaian/bobot', ShowGradingWeightsController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.weights');
    Route::put('/penilaian/{assignment}/bobot', UpdateAssignmentWeightsController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.weights.update');
    Route::get('/penilaian/sumatif', ShowGradingSumatifController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sumatif');
    Route::get('/penilaian/{assignment}/sumatif/export-excel', ExportSumatifExcelController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sumatif.export');
    Route::post('/penilaian/{assignment}/sumatif/import-excel', ImportSumatifScoresController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sumatif.import');
    Route::post('/penilaian/{assignment}/sumatif/kolom', StoreSumatifAssessmentController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sumatif.assessments.store');
    Route::put('/penilaian/{assignment}/sumatif/{assessment}', UpdateSumatifAssessmentController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sumatif.assessments.update');
    Route::put('/penilaian/{assignment}/sumatif', SaveSumatifScoresController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sumatif.save');
    Route::delete('/penilaian/{assignment}/sumatif/{assessment}', DeleteSumatifAssessmentController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sumatif.assessments.destroy');
    Route::get('/penilaian/sas', ShowGradingSasController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sas');
    Route::get('/penilaian/{assignment}/sas/export-excel', ExportSasExcelController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sas.export');
    Route::post('/penilaian/{assignment}/sas/import-excel', ImportTermExamScoresController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sas.import');
    Route::put('/penilaian/{assignment}/sas', SaveTermExamScoresController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.sas.save');
    Route::put('/penilaian/{assignment}/capaian', SaveCompetencyDescriptionsController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.competency.save');
    Route::post('/penilaian/{assignment}/kirim', SubmitAssignmentScoresController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.submit');
    Route::post('/penilaian/{assignment}/batal-kirim', CancelAssignmentSubmissionController::class)
        ->middleware('can:grading.scores.input')
        ->name('grading.cancel-submit');
    Route::post('/penilaian/{assignment}/template-rdm/{type}', UploadRdmTemplateController::class)
        ->whereIn('type', ['sumatif', 'sas'])
        ->middleware('can:grading.scores.input')
        ->name('grading.rdm-template.upload');
    Route::get('/penilaian/{assignment}/export-rdm/{type}', ExportRdmTemplateController::class)
        ->whereIn('type', ['sumatif', 'sas'])
        ->middleware('can:grading.scores.input')
        ->name('grading.rdm-template.export');
    Route::delete('/penilaian/{assignment}/template-rdm/{type}', DeleteRdmTemplateController::class)
        ->whereIn('type', ['sumatif', 'sas'])
        ->middleware('can:grading.scores.input')
        ->name('grading.rdm-template.destroy');

    // Tugas Tambahan: Ekstrakurikuler & Wali Kelas
    Route::get('/tugas-tambahan/ekstrakurikuler', ShowExtracurricularDutyController::class)
        ->middleware('can:homeroom.extracurricular.manage')
        ->name('homeroom.extracurricular-duty');
    Route::post('/tugas-tambahan/ekstrakurikuler/{extracurricular}/peserta', EnrollExtracurricularStudentController::class)
        ->middleware('can:homeroom.extracurricular.manage')
        ->name('homeroom.extracurricular-duty.enroll');
    Route::delete('/tugas-tambahan/ekstrakurikuler/{extracurricular}/peserta/{record}', RemoveExtracurricularStudentController::class)
        ->middleware('can:homeroom.extracurricular.manage')
        ->name('homeroom.extracurricular-duty.remove');
    Route::put('/tugas-tambahan/ekstrakurikuler/{extracurricular}/nilai', SaveExtracurricularScoresController::class)
        ->middleware('can:homeroom.extracurricular.manage')
        ->name('homeroom.extracurricular-duty.save');
    Route::get('/wali-kelas', ShowHomeroomController::class)
        ->middleware('can:homeroom.progress.view')
        ->name('homeroom.index');
    Route::get('/wali-kelas/santri', ShowHomeroomStudentsController::class)
        ->middleware('can:homeroom.progress.view')
        ->name('homeroom.students');
    Route::get('/wali-kelas/santri/{student}/edit', EditHomeroomStudentController::class)
        ->middleware('can:homeroom.progress.view')
        ->name('homeroom.students.edit');
    Route::put('/wali-kelas/santri/{student}', UpdateHomeroomStudentController::class)
        ->middleware('can:homeroom.progress.view')
        ->name('homeroom.students.update');
    Route::get('/wali-kelas/absensi-kepribadian', ShowHomeroomAttendanceController::class)
        ->middleware('can:homeroom.attendance.manage')
        ->name('homeroom.attendance');
    Route::put('/wali-kelas/absensi-kepribadian', SaveAttendancesAndPersonalitiesController::class)
        ->middleware('can:homeroom.attendance.manage')
        ->name('homeroom.attendance.save');
    Route::get('/wali-kelas/prestasi', ShowHomeroomAchievementsController::class)
        ->middleware('can:homeroom.progress.view')
        ->name('homeroom.achievements');
    Route::post('/wali-kelas/prestasi', StoreStudentAchievementController::class)
        ->middleware('can:homeroom.progress.view')
        ->name('homeroom.achievements.store');
    Route::delete('/wali-kelas/prestasi/{achievement}', DeleteStudentAchievementController::class)
        ->middleware('can:homeroom.progress.view')
        ->name('homeroom.achievements.destroy');
    Route::get('/wali-kelas/catatan', ShowHomeroomNotesController::class)
        ->middleware('can:homeroom.notes.edit')
        ->name('homeroom.notes');
    Route::put('/wali-kelas/catatan', SaveHomeroomNotesController::class)
        ->middleware('can:homeroom.notes.edit')
        ->name('homeroom.notes.save');

    // Rapor
    Route::get('/rapor/ekstrakurikuler', ShowExtracurricularsController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('homeroom.extracurriculars');
    Route::post('/rapor/ekstrakurikuler', StoreExtracurricularController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('homeroom.extracurriculars.store');
    Route::get('/rapor/ekstrakurikuler/{extracurricular}/edit', EditExtracurricularController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('homeroom.extracurriculars.edit');
    Route::put('/rapor/ekstrakurikuler/{extracurricular}', UpdateExtracurricularController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('homeroom.extracurriculars.update');
    Route::delete('/rapor/ekstrakurikuler/{extracurricular}', DeleteExtracurricularController::class)
        ->middleware('can:academic.subjects.manage')
        ->name('homeroom.extracurriculars.destroy');
    Route::get('/rapor/pengaturan-cetak', ShowReportSettingsController::class)
        ->middleware('can:academic.settings.manage')
        ->name('report-cards.settings');
    Route::put('/rapor/pengaturan-cetak', UpdatePrintSettingsController::class)
        ->middleware('can:academic.settings.manage')
        ->name('report-cards.settings.update');
    Route::get('/rapor/status-nilai', ShowGradingStatusController::class)
        ->middleware('can:homeroom.progress.view')
        ->name('grading.status');
    Route::post('/rapor/status-nilai/{assignment}/buka-kunci', UnlockAssignmentScoresController::class)
        ->middleware('can:grading.scores.unlock')
        ->name('grading.unlock');
    Route::get('/rapor', ShowReportCardsController::class)
        ->middleware('can:report_cards.ledger.view')
        ->name('report-cards.index');
    Route::get('/rapor/peringkat', ShowReportCardRankingsController::class)
        ->middleware('can:report_cards.ledger.view')
        ->name('report-cards.rankings');
    Route::get('/rapor/peringkat/cetak', PrintReportCardRankingsController::class)
        ->middleware('can:report_cards.ledger.view')
        ->name('report-cards.rankings.print');
    Route::get('/rapor/peringkat/export.xlsx', ExportReportCardRankingsExcelController::class)
        ->middleware('can:report_cards.ledger.view')
        ->name('report-cards.rankings.export');
    Route::get('/rapor/arsip', ShowReportCardArchiveController::class)
        ->middleware('can:report_cards.ledger.view')
        ->name('report-cards.archive');
    Route::get('/rapor/cetak/santri/{student}', PrintStudentReportCardController::class)
        ->middleware('can:report_cards.pdf.export')
        ->name('report-cards.print.student');
    Route::get('/rapor/cetak/santri/{student}/rekap', PrintStudentRecapController::class)
        ->middleware('can:report_cards.pdf.export')
        ->name('report-cards.print.recap');
    Route::get('/rapor/cetak/santri/{student}/lampiran', PrintStudentAttachmentController::class)
        ->middleware('can:report_cards.pdf.export')
        ->name('report-cards.print.attachment');
    Route::get('/rapor/cetak/kelas/{classroom}/rapor', PrintBatchReportCardsController::class)
        ->middleware('can:report_cards.pdf.export')
        ->name('report-cards.print.batch');
    Route::get('/rapor/cetak/kelas/{classroom}/nilai', PrintClassroomScoresController::class)
        ->middleware('can:report_cards.pdf.export')
        ->name('report-cards.print.scores');
    Route::get('/rapor/cetak/kelas/{classroom}/sampul', PrintClassroomCoversController::class)
        ->middleware('can:report_cards.pdf.export')
        ->name('report-cards.print.covers');
    Route::get('/rapor/cetak/kelas/{classroom}/biodata', PrintClassroomBiodataController::class)
        ->middleware('can:report_cards.pdf.export')
        ->name('report-cards.print.biodata');
    Route::get('/rapor/cetak/kelas/{classroom}/leger', PrintClassroomLedgerController::class)
        ->middleware('can:report_cards.ledger.view')
        ->name('report-cards.print.ledger');
    Route::get('/rapor/export/kelas/{classroom}/leger.xlsx', ExportClassroomLedgerExcelController::class)
        ->middleware('can:report_cards.ledger.view')
        ->name('report-cards.export.ledger');

    // Pengguna & Administrasi
    Route::get('/pengguna', ShowUsersController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.index');
    Route::get('/pengguna/template-excel', DownloadUserTemplateController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.template');
    Route::get('/pengguna/export-excel', ExportUsersController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.export');
    Route::post('/pengguna/import-excel', ImportUsersController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.import');
    Route::post('/pengguna', StoreUserController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.store');
    Route::get('/pengguna/{user}/edit', EditUserController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.edit');
    Route::get('/pengguna/{user}', ShowUserDetailController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.show');
    Route::get('/pengguna/{user}/kata-sandi', RevealUserPasswordController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.password.reveal');
    Route::put('/pengguna/{user}', UpdateUserController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.update');
    Route::delete('/pengguna/{user}', DeleteUserController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.destroy');
    Route::patch('/pengguna/{user}/status', ToggleUserStatusController::class)
        ->middleware('can:access_control.users.manage')
        ->name('users.toggle-status');
    Route::get('/administrasi/peran', ShowRolesController::class)
        ->middleware('can:access_control.users.manage')
        ->name('access-control.roles');
    Route::put('/administrasi/peran', SaveAdministrativeRolesController::class)
        ->middleware('can:access_control.users.manage')
        ->name('access-control.roles.update');
    Route::get('/administrasi/backup-restore', ShowBackupRestoreController::class)
        ->middleware('can:access_control.users.manage')
        ->name('access-control.backup');
    Route::post('/administrasi/backup-restore', CreateBackupController::class)
        ->middleware('can:access_control.users.manage')
        ->name('access-control.backup.store');
    Route::post('/administrasi/backup-restore/restore', RestoreBackupController::class)
        ->middleware('can:access_control.users.manage')
        ->name('access-control.backup.restore');
    Route::get('/administrasi/backup-restore/{filename}', DownloadBackupController::class)
        ->middleware('can:access_control.users.manage')
        ->name('access-control.backup.download');
});
