<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AcademicPeriodController;
use App\Http\Controllers\Api\SchoolClassController;
use App\Http\Controllers\Api\EducationLevelController;
use App\Http\Controllers\Api\EducationProgramController;
use App\Http\Controllers\Api\SpecializationController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\GuardianController;
use App\Http\Controllers\Api\StudentGuardianController;
use App\Http\Controllers\Api\DeliberationController;
use App\Http\Controllers\Api\DeliberationResultController;
use App\Http\Controllers\Api\ReportCardController;
use App\Http\Controllers\Api\ReportCardItemController;


use App\Http\Controllers\Api\AssessmentController;
use App\Http\Controllers\Api\AssessmentTypeController;
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\GradeHistoryController;
use App\Http\Controllers\Api\GradeValidationController;
use App\Http\Controllers\Api\ClassSubjectController;
use App\Http\Controllers\Api\TeacherAssignmentController;
use App\Http\Controllers\Api\GradingScaleController;
use App\Http\Controllers\Api\TeacherController;

use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\Teacher\AssignmentController as TeacherAssignmentPortalController;
use App\Http\Controllers\Api\Teacher\EnrollmentController as TeacherEnrollmentPortalController;
use App\Http\Controllers\Api\Teacher\AssessmentController as TeacherAssessmentPortalController;
use App\Http\Controllers\Api\Teacher\GradeController as TeacherGradePortalController;
use App\Http\Controllers\Api\Teacher\GradeHistoryController as TeacherGradeHistoryPortalController;
use App\Http\Controllers\Api\Teacher\GradeValidationController as TeacherGradeValidationPortalController;
use App\Http\Controllers\Api\Teacher\DeliberationController as TeacherDeliberationPortalController;
use App\Http\Controllers\Api\Teacher\ReportCardController as TeacherReportCardPortalController;
use App\Http\Controllers\Api\Student\ProfileController as StudentProfilePortalController;
use App\Http\Controllers\Api\Student\EnrollmentController as StudentEnrollmentPortalController;
use App\Http\Controllers\Api\Student\GradeController as StudentGradePortalController;
use App\Http\Controllers\Api\Student\DeliberationResultController as StudentDeliberationResultPortalController;
use App\Http\Controllers\Api\Student\ReportCardController as StudentReportCardPortalController;
use App\Http\Controllers\Api\Guardian\StudentController as GuardianStudentPortalController;
use App\Http\Controllers\Api\Guardian\EnrollmentController as GuardianEnrollmentPortalController;
use App\Http\Controllers\Api\Guardian\GradeController as GuardianGradePortalController;
use App\Http\Controllers\Api\Guardian\DeliberationResultController as GuardianDeliberationResultPortalController;
use App\Http\Controllers\Api\Guardian\ReportCardController as GuardianReportCardPortalController;

// Public authentication routes.
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes requiring authentication.
Route::middleware('auth:sanctum')->group(function () {

    // Allow logout under auth:sanctum without active/approved restriction.
    Route::post('/logout', [AuthController::class, 'logout']);

    // Protected routes requiring an approved and active account.
    Route::middleware('approved.active')->group(function () {

        // Authenticated user info.
        Route::get('/user', [AuthController::class, 'user']);

        // User account management.
        Route::apiResource('users', UserController::class)
            ->only(['index', 'show', 'update']);

        // Academic management.
        Route::apiResource('students', StudentController::class);
        Route::apiResource('academic-years', AcademicYearController::class);
        Route::apiResource('academic-periods', AcademicPeriodController::class);
        Route::apiResource('school-classes', SchoolClassController::class);
        Route::apiResource('education-levels', EducationLevelController::class);
        Route::apiResource('education-programs', EducationProgramController::class);
        Route::apiResource('specializations', SpecializationController::class);
        Route::apiResource('enrollments', EnrollmentController::class);
        Route::apiResource('guardians', GuardianController::class);
        Route::apiResource('student-guardians', StudentGuardianController::class);
        Route::apiResource('deliberations', DeliberationController::class);
        Route::apiResource('deliberation-results', DeliberationResultController::class);

        // Report cards.
        Route::post(
            'report-cards/{report_card}/publish',
            [ReportCardController::class, 'publish']
        );

        Route::apiResource('report-cards', ReportCardController::class);

        Route::patch(
            'report-card-items/{report_card_item}',
            [ReportCardItemController::class, 'update']
        );

        Route::apiResource('assessments', AssessmentController::class);
        Route::apiResource('assessment-types', AssessmentTypeController::class);

        Route::apiResource('grades', GradeController::class);

        Route::apiResource('grade-histories', GradeHistoryController::class)
            ->only(['index', 'show']);

        Route::apiResource('grade-validations', GradeValidationController::class)
            ->only(['index', 'store', 'show', 'update']);

        Route::apiResource('class-subjects', ClassSubjectController::class);
        Route::apiResource('teachers', TeacherController::class);
        Route::apiResource('teacher-assignments', TeacherAssignmentController::class);

        Route::apiResource('grading-scales', GradingScaleController::class);
        Route::apiResource('subjects', SubjectController::class);

        Route::prefix('teacher')->name('teacher.')->group(function () {
            Route::get('assignments', [TeacherAssignmentPortalController::class, 'index'])->name('assignments.index');
            Route::get('enrollments', [TeacherEnrollmentPortalController::class, 'index'])->name('enrollments.index');
            Route::get('enrollments/{enrollment}', [TeacherEnrollmentPortalController::class, 'show'])->name('enrollments.show');
            Route::get('assessments', [TeacherAssessmentPortalController::class, 'index'])->name('assessments.index');
            Route::get('assessments/{assessment}', [TeacherAssessmentPortalController::class, 'show'])->name('assessments.show');
            Route::apiResource('grades', TeacherGradePortalController::class);
            Route::apiResource('grade-histories', TeacherGradeHistoryPortalController::class)->only(['index', 'show']);
            Route::apiResource('grade-validations', TeacherGradeValidationPortalController::class)->only(['index', 'store', 'show']);
            Route::get('deliberations', [TeacherDeliberationPortalController::class, 'index'])->name('deliberations.index');
            Route::get('deliberations/{deliberation}', [TeacherDeliberationPortalController::class, 'show'])->name('deliberations.show');
            Route::get('report-cards', [TeacherReportCardPortalController::class, 'index'])->name('report-cards.index');
            Route::get('report-cards/{report_card}', [TeacherReportCardPortalController::class, 'show'])->name('report-cards.show');
        });

        Route::prefix('student')->name('student.')->group(function () {
            Route::get('profile', [StudentProfilePortalController::class, 'show'])->name('profile.show');
            Route::get('enrollments', [StudentEnrollmentPortalController::class, 'index'])->name('enrollments.index');
            Route::get('enrollments/{enrollment}', [StudentEnrollmentPortalController::class, 'show'])->name('enrollments.show');
            Route::get('grades', [StudentGradePortalController::class, 'index'])->name('grades.index');
            Route::get('grades/{grade}', [StudentGradePortalController::class, 'show'])->name('grades.show');
            Route::get('deliberation-results', [StudentDeliberationResultPortalController::class, 'index'])->name('deliberation-results.index');
            Route::get('report-cards', [StudentReportCardPortalController::class, 'index'])->name('report-cards.index');
            Route::get('report-cards/{report_card}', [StudentReportCardPortalController::class, 'show'])->name('report-cards.show');
        });

        Route::prefix('guardian')->name('guardian.')->group(function () {
            Route::get('students', [GuardianStudentPortalController::class, 'index'])->name('students.index');
            Route::get('students/{student}', [GuardianStudentPortalController::class, 'show'])->name('students.show');
            Route::get('students/{student}/enrollments', [GuardianEnrollmentPortalController::class, 'index'])->name('students.enrollments.index');
            Route::get('students/{student}/grades', [GuardianGradePortalController::class, 'index'])->name('students.grades.index');
            Route::get('students/{student}/deliberation-results', [GuardianDeliberationResultPortalController::class, 'index'])->name('students.deliberation-results.index');
            Route::get('students/{student}/report-cards', [GuardianReportCardPortalController::class, 'index'])->name('students.report-cards.index');
            Route::get('students/{student}/report-cards/{report_card}', [GuardianReportCardPortalController::class, 'show'])->name('students.report-cards.show');
        });

    });

});
