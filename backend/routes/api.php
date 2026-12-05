<?php


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\AcademicPeriodController;
use App\Http\Controllers\Api\SchoolClassController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\GradingScaleController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::apiResource('students', StudentController::class);
    Route::apiResource('academic-years', AcademicYearController::class);
    Route::apiResource('academic-periods', AcademicPeriodController::class);
    Route::apiResource('school-classes', SchoolClassController::class);

    // Teachers
    Route::apiResource('teachers', TeacherController::class);

    // Grading scales
    Route::apiResource('grading-scales', GradingScaleController::class);
});
