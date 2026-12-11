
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
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\AssessmentController;
use App\Http\Controllers\Api\AssessmentTypeController;
use App\Http\Controllers\Api\GradeValidationController;

// Public authentication routes.
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes requiring authentication.
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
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
    Route::post(
        'report-cards/{report_card}/publish',
        [ReportCardController::class, 'publish']
    );
    Route::apiResource('report-cards', ReportCardController::class);
    Route::patch(
        'report-card-items/{report_card_item}',
        [ReportCardItemController::class, 'update']
    );

    // Évaluations (Dev 3, membre B)
    Route::apiResource('assessment-types', AssessmentTypeController::class);
    Route::apiResource('assessments', AssessmentController::class);

    // Validation des notes (Dev 3, membre B) : soumettre, puis approuver ou rejeter
    Route::post('/assessments/{assessment}/validations', [GradeValidationController::class, 'submit']);
    Route::post('/grade-validations/{grade_validation}/approve', [GradeValidationController::class, 'approve']);
    Route::post('/grade-validations/{grade_validation}/reject', [GradeValidationController::class, 'reject']);
    Route::apiResource('grade-validations', GradeValidationController::class)->only(['index', 'show']);

    // Notes (Dev 3, membre A) : la saisie en lot et l'historique avant apiResource
    Route::post('/assessments/{assessment}/grades/bulk', [GradeController::class, 'bulkStore']);
    Route::get('/grades/{grade}/histories', [GradeController::class, 'histories']);
    Route::apiResource('grades', GradeController::class);
});
