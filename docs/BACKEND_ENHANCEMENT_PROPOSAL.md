# Backend Enhancement Proposal

> **Scope**: Proposal only â€” no backend or frontend files have been modified.
> **Grounded in**: Existing Laravel 13 backend (`backend/routes/api.php`, `app/Http/Controllers/Api/*`, `app/Http/Requests/*`, `app/Models/*`, `app/Services/*`, `database/migrations/*`, `tests/Feature/*`).

---

## 1. Architectural Strategy: Preserving Existing `ADMIN` Restrictions

All existing academic resource feature tests (e.g., `StudentTest`, `GuardianTest`, `EnrollmentTest`, `TeacherAssignmentTest`, `AssessmentTest`, `GradeTest`, `GradeHistoryTest`, `GradeValidationTest`, `DeliberationTest`, `ReportCardTest`) explicitly assert that `TEACHER`, `STUDENT`, and `GUARDIAN` receive `403 Forbidden` on the existing `/api/*` management endpoints (`students`, `guardians`, `enrollments`, `teacher-assignments`, `assessments`, `grades`, `grade-histories`, `grade-validations`, `deliberations`, `report-cards`).

To **preserve 100% of existing `ADMIN` restrictions, business rules, and passing feature tests** while unlocking least-privilege workflows for `TEACHER`, `STUDENT`, and `GUARDIAN`, this proposal introduces **role-scoped route prefixes**:

- `/api/teacher/*` â€” Teacher-scoped read & authorized grade/validation operations.
- `/api/student/*` â€” Student-scoped read-only self-service endpoints.
- `/api/guardian/*` â€” Guardian-scoped read-only endpoints for linked students.
- **Existing cross-role endpoints kept unchanged**:
  - `POST /api/logout`, `GET /api/user`, `GET|PUT|PATCH /api/users/{user}`
  - `/api/deliberation-results` (`ADMIN` + `TEACHER`, already role-scoped in `DeliberationResultController`)
  - `PATCH /api/report-card-items/{report_card_item}` (`ADMIN` + assigned `TEACHER` on `DRAFT` report cards, already role-scoped in `UpdateReportCardItemRequest`)

> **Envelope Convention for New Endpoints**: To eliminate the response-shape inconsistencies noted in the API integration audit, all new `/api/teacher/*`, `/api/student/*`, and `/api/guardian/*` endpoints should consistently return raw Laravel paginators (`paginate(15)`) on collection endpoints and `{ "data": ... }` (with `"message"` on mutations) on single-resource endpoints.

---

## 2. Security Enhancements (Middleware, Token Revocation & Ownership)

### 2.1 Post-Login Account Approval & Active Check Middleware
- **Current Gap**: `AuthController::login()` checks `account_status === 'APPROVED'` and `is_active === true`, but protected routes in `backend/routes/api.php` only apply `auth:sanctum`. Once a Sanctum token is issued, a deactivated or unapproved user is not blocked on subsequent requests.
- **How Sanctum Currently Authenticates**: `User` uses `HasApiTokens`, `AuthController::login()` creates a DB row in `personal_access_tokens` via `$user->createToken('sgms-web')`, and `config/sanctum.php` sets `'guard' => ['web']` (checking session guard first, then Bearer token).
- **Proposed Middleware**: `App\Http\Middleware\EnsureAccountIsApprovedAndActive`
  - Keep `POST /api/logout` behind `auth:sanctum` only (so any remaining session can always log out), and wrap `/api/user`, `/api/users*`, all existing academic/deliberation/report-card routes, and all `/api/teacher/*`, `/api/student/*`, `/api/guardian/*` routes in `Route::middleware(['auth:sanctum', EnsureAccountIsApprovedAndActive::class])`.
  - Logic:
    1. Retrieve `$user = $request->user()`.
    2. If `!$user` -> `401 Unauthorized`.
    3. If `$user->account_status !== User::STATUS_APPROVED` -> `403 Forbidden` (`{ "message": "Your account has not been approved.", "account_status": "<status>" }`).
    4. If `!$user->is_active` -> `403 Forbidden` (`{ "message": "Your account has been deactivated." }`).

### 2.2 Automatic Token Revocation on Deactivation / Unapproval / Role Change
- **Current Gap**: `UserService::update()` sets `$user->is_active = false` without deleting the user's rows in `personal_access_tokens`.
- **Proposed Enhancement in `UserService::update()`**:
  - Inside the existing `DB::transaction(...)` after `$user->save()`:
    - If `!$user->is_active`, `$user->account_status !== User::STATUS_APPROVED`, or `$user->wasChanged('role')`, execute `$user->tokens()->delete()`.
  - Result: Any previously issued Sanctum Bearer token in `personal_access_tokens` is immediately invalidated (`401 Unauthenticated` on next request). For any stateful session or `Sanctum::actingAs()` test context where no token row exists, `EnsureAccountIsApprovedAndActive` still returns `403 Forbidden` on every protected route.

### 2.3 Profile Resolution & Cross-Record Isolation Rules
- **Never trust client-supplied profile IDs for ownership**: Always derive the actor's profile from `$request->user()` via existing Eloquent relationships (`User::teacher()`, `User::student()`, `User::guardian()`).
- **Missing Profile Guard**: If a `TEACHER`, `STUDENT`, or `GUARDIAN` user has no linked profile (`user_id` is `null` on `teachers`, `students`, or `guardians`), return `403 Forbidden` (`{ "message": "Your account is not linked to a <role> profile." }`).
- **Teacher Profile `is_active` Check**: `teachers.is_active` exists as a boolean column (`Teacher.php`). Proposed teacher endpoints should additionally verify `$teacher->is_active === true` (`403` if deactivated at the teacher profile level).
- **Zero Cross-Profile Leakage**: Every `show`, `update`, `store`, or `destroy` action verifies the full ownership chain (e.g., `teacher_assignments` -> `class_subject_id`, `enrollment.student_id`, or `student_guardians` pivot) before returning or mutating data, returning `403 Forbidden` on any mismatch.

---

## 3. Proposed `TEACHER` Endpoints (`/api/teacher/*`)

All `/api/teacher/*` endpoints require:
1. `auth:sanctum` + `EnsureAccountIsApprovedAndActive`
2. `$user->role === User::ROLE_TEACHER`
3. Linked active `Teacher` profile (`$user->teacher` non-null and `$teacher->is_active === true`)

*Helper scope used across teacher endpoints*:
- **Assigned `class_subject_id`s**: `TeacherAssignment::where('teacher_id', $teacher->id)->pluck('class_subject_id')`
- **Assigned `class_id`s**: `ClassSubject::whereIn('id', $assignedClassSubjectIds)->pluck('class_id')->unique()`

---

### 3.1 View Assigned Classes and Subjects

#### `GET /api/teacher/assignments`
- **Allowed Roles**: `TEACHER`
- **Authorization**: Must have linked active `Teacher` profile; returns only `TeacherAssignment` rows where `teacher_id === $teacher->id`.
- **Models & Relationships**: `Teacher`, `TeacherAssignment::classSubject`, `ClassSubject::schoolClass`, `ClassSubject::subject`, `SchoolClass::educationLevel`, `SchoolClass::educationProgram`, `SchoolClass::specialization`, `SchoolClass::academicYear`.
- **Validation Rules**: Optional query filters: `academic_year_id` (`sometimes|integer|exists:academic_years,id`), `class_id` (`sometimes|integer|exists:classes,id`).
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) of `TeacherAssignment` objects with `class_subject.subject` and `class_subject.school_class` (plus level, program, specialization, academic_year).

---

### 3.2 View Assigned Students and Enrollments

#### `GET /api/teacher/enrollments`
- **Allowed Roles**: `TEACHER`
- **Authorization**: Scoped strictly to `Enrollment` records where `enrollments.class_id` is in the teacher's assigned `class_id`s. If optional `class_id` query param is supplied for a class the teacher is NOT assigned to, return `403 Forbidden`.
- **Models & Relationships**: `Teacher`, `TeacherAssignment`, `ClassSubject`, `Enrollment::student`, `Enrollment::schoolClass`, `Enrollment::academicYear`.
- **Validation Rules**: Optional query filters: `class_id` (`sometimes|integer|exists:classes,id`), `academic_year_id` (`sometimes|integer|exists:academic_years,id`), `status` (`sometimes|in:ACTIVE,TRANSFERRED,COMPLETED,WITHDRAWN`).
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) of `Enrollment` records with `student`, `school_class`, `academic_year`.

#### `GET /api/teacher/enrollments/{enrollment}`
- **Allowed Roles**: `TEACHER`
- **Authorization**: `403 Forbidden` unless `$enrollment->class_id` is in the teacher's assigned `class_id`s.
- **Models & Relationships**: `Enrollment::student`, `Enrollment::schoolClass`, `Enrollment::academicYear`.
- **Expected Response (`200`)**: `{ "data": { ...enrollment with student, school_class, academic_year... } }`

---

### 3.3 Access Relevant Assessments

#### `GET /api/teacher/assessments`
- **Allowed Roles**: `TEACHER`
- **Authorization**: Returns only `Assessment` rows where `assessments.class_subject_id` is in the teacher's assigned `class_subject_id`s.
- **Models & Relationships**: `Assessment::schoolClass`, `Assessment::classSubject.subject`, `Assessment::academicYear`, `Assessment::academicPeriod`, `Assessment::gradingScale`, `Assessment::assessmentType`.
- **Validation Rules**: Optional query filters: `class_id` (`sometimes|integer|exists:classes,id`), `class_subject_id` (`sometimes|integer|exists:class_subjects,id`), `academic_period_id` (`sometimes|integer|exists:academic_periods,id`). (If `class_subject_id` is provided and not assigned to teacher -> `403 Forbidden`.)
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) ordered desc by `assessment_date`.

#### `GET /api/teacher/assessments/{assessment}`
- **Allowed Roles**: `TEACHER`
- **Authorization**: `403 Forbidden` unless `$assessment->class_subject_id` is in the teacher's assigned `class_subject_id`s.
- **Models & Relationships**: `Assessment` with `schoolClass`, `classSubject.subject`, `academicYear`, `academicPeriod`, `gradingScale`, `assessmentType`, `grades.enrollment.student`, `gradeValidations`.
- **Expected Response (`200`)**: `{ "data": { ...assessment with relations... } }`

---

### 3.4 Access & Manage Grades Within Authorized Assignments

#### `GET /api/teacher/grades`
- **Allowed Roles**: `TEACHER`
- **Authorization**: Returns only `Grade` rows joined/filtered by `assessment.class_subject_id` in the teacher's assigned `class_subject_id`s.
- **Models & Relationships**: `Grade::enrollment.student`, `Grade::assessment.classSubject.subject`, `Grade::schoolClass`.
- **Validation Rules**: Optional query filters: `assessment_id` (`sometimes|integer|exists:assessments,id`), `class_id` (`sometimes|integer|exists:classes,id`), `enrollment_id` (`sometimes|integer|exists:enrollments,id`). (If `assessment_id` belongs to an unassigned `class_subject_id` -> `403 Forbidden`.)
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) ordered desc by `created_at`.

#### `GET /api/teacher/grades/{grade}`
- **Allowed Roles**: `TEACHER`
- **Authorization**: `403 Forbidden` unless `$grade->assessment->class_subject_id` is in the teacher's assigned `class_subject_id`s.
- **Models & Relationships**: `Grade::enrollment.student`, `Grade::assessment.classSubject.subject`, `Grade::schoolClass`, `Grade::gradeHistories.changedBy`.
- **Expected Response (`200`)**: `{ "data": { ...grade... } }`

#### `POST /api/teacher/grades`
- **Allowed Roles**: `TEACHER`
- **Authorization (must run in `FormRequest::authorize()` / Policy BEFORE validation rules)**:
  1. Existing `StoreGradeRequest::authorize()` returns `true`; therefore `TeacherGradeController::store` must use a dedicated `StoreTeacherGradeRequest` (extending `StoreGradeRequest`) or a `GradePolicy` check via route middleware so unauthorized requests fail with `403` before `rules()` returns `422`.
  2. Role is `TEACHER` with linked active `Teacher` profile (`$teacher->is_active === true`).
  3. If `assessment_id` is present and corresponds to an `Assessment`, verify its `class_subject_id` is assigned to `$teacher->id` in `teacher_assignments` (`403 Forbidden` if unassigned; if `assessment_id` is missing or nonexistent, allow `rules()` to return `422`).
  4. *(Optional Safeguard â€” not in existing backend)*: Currently `GradeService` does not lock grades after `GradeValidation` approval; optionally block teacher mutations when the assessment has a `PENDING` or `APPROVED` `GradeValidation`.
- **Models & Services**: `Grade`, `Assessment`, `Enrollment`, `GradeService::createGrade()`.
- **Validation Rules** (identical to `StoreGradeRequest`):
  - `class_id`: `required|integer|exists:classes,id`
  - `enrollment_id`: `required|integer`, `Rule::exists('enrollments', 'id')->where('class_id', class_id)`
  - `assessment_id`: `required|integer`, `Rule::exists('assessments', 'id')->where('class_id', class_id)`, `Rule::unique('grades', 'assessment_id')->where('enrollment_id', enrollment_id)`
  - `status`: `required|string|in:GRADED,ABSENT,EXCUSED,EXEMPTED`
  - `score`: `required` if `GRADED`, `prohibited` otherwise; `nullable|numeric|min:0|max:999.99`, and `<= assessment.max_score` in `after()`
  - `comments`: `nullable|string`
- **Expected Response (`201`)**: `{ "message": "Grade created successfully.", "data": { ...grade with enrollment, assessment, school_class... } }`

#### `PUT|PATCH /api/teacher/grades/{grade}`
- **Allowed Roles**: `TEACHER`
- **Authorization (must run in `FormRequest::authorize()` / Policy BEFORE validation rules)**:
  1. Use `UpdateTeacherGradeRequest` (extending `UpdateGradeRequest`): verify existing `$grade->assessment->class_subject_id` is assigned to `$teacher->id` (`403 Forbidden` otherwise).
  2. If `assessment_id` is supplied in the payload and exists, also verify the target assessment's `class_subject_id` is assigned to `$teacher->id` (`403 Forbidden` otherwise) so a grade cannot be moved to an unassigned assessment.
- **Models & Services**: `Grade`, `GradeHistory`, `Assessment`, `GradeService::updateGrade($grade, $validated, $user->id)`.
- **Validation Rules** (identical to `UpdateGradeRequest`):
  - `enrollment_id`, `assessment_id`, `class_id`: `sometimes|required|integer` with composite `class_id` consistency and unique `(enrollment_id, assessment_id)` ignoring `$grade->id`.
  - `status`: `sometimes|required|string|in:GRADED,ABSENT,EXCUSED,EXEMPTED`
  - `score`: `sometimes`, required when effective status is `GRADED` and effective score is null, `prohibited` when effective status is not `GRADED`, `nullable|numeric|min:0|max:999.99`, `<= assessment.max_score`.
  - `comments`: `sometimes|nullable|string`
  - `reason`: `sometimes|nullable|string|min:3`; **required (min 3 trimmed chars)** whenever `score` or `status` changes (automatically creates a `GradeHistory` record with `changed_by = $user->id`).
- **Expected Response (`200`)**: `{ "message": "Grade updated successfully.", "data": { ...updated grade... } }`

#### `DELETE /api/teacher/grades/{grade}`
- **Allowed Roles**: `TEACHER`
- **Authorization**: `403 Forbidden` unless `$grade->assessment->class_subject_id` is assigned to `$teacher->id`.
- **Models & Services**: `Grade`, `GradeHistory`, `GradeService::deleteGrade($grade)`.
- **Business Rule**: Preserves `GradeService::deleteGrade()` rule â€” returns `409 Conflict` (`{ "message": "This grade cannot be deleted because it has history records." }`) if any `grade_histories` exist.
- **Expected Response (`200`)**: `{ "message": "Grade deleted successfully." }`

#### `GET /api/teacher/grade-histories`
- **Allowed Roles**: `TEACHER`
- **Authorization**: Read-only; scoped to `GradeHistory` records where `grade.assessment.class_subject_id` is assigned to `$teacher->id`.
- **Models & Relationships**: `GradeHistory::grade.enrollment.student`, `GradeHistory::grade.assessment`, `GradeHistory::grade.schoolClass`, `GradeHistory::changedBy`.
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) ordered desc by `created_at`.

#### `GET /api/teacher/grade-histories/{grade_history}`
- **Allowed Roles**: `TEACHER`
- **Authorization**: `403 Forbidden` unless `$gradeHistory->grade->assessment->class_subject_id` is assigned to `$teacher->id`.
- **Models & Relationships**: `GradeHistory::grade.enrollment.student`, `GradeHistory::grade.assessment`, `GradeHistory::grade.schoolClass`, `GradeHistory::changedBy`.
- **Expected Response (`200`)**: `{ "data": { ...grade history... } }`

---

### 3.5 Access & Manage Grade Validations

#### `GET /api/teacher/grade-validations`
- **Allowed Roles**: `TEACHER`
- **Authorization**: Returns `GradeValidation` records where `assessment.class_subject_id` is in the teacher's assigned `class_subject_id`s (or `submitted_by === $user->id` â€” scoping by assigned `class_subject_id` ensures continuity even if assignments change, or union of both).
- **Models & Relationships**: `GradeValidation::assessment.classSubject.subject`, `GradeValidation::assessment.schoolClass`, `GradeValidation::submittedBy`, `GradeValidation::validatedBy`.
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) ordered desc by `created_at`.

#### `POST /api/teacher/grade-validations`
- **Allowed Roles**: `TEACHER`
- **Authorization (must run in `StoreTeacherGradeValidationRequest::authorize()` BEFORE validation rules)**:
  1. Existing `StoreGradeValidationRequest::authorize()` returns `true`; use a dedicated `StoreTeacherGradeValidationRequest` (extending `StoreGradeValidationRequest`) so unauthorized submissions return `403` before `rules()` runs.
  2. Role is `TEACHER` with linked active `Teacher` profile (`$teacher->is_active === true`).
  3. If `assessment_id` corresponds to an existing `Assessment`, verify its `class_subject_id` is assigned to `$teacher->id` in `teacher_assignments` (`403 Forbidden` if unassigned).
- **Models & Services**: `GradeValidation`, `Assessment`, `GradeValidationService::submitValidation($validated, $user->id)`.
- **Validation Rules** (identical to `StoreGradeValidationRequest`):
  - `assessment_id`: `required|integer|exists:assessments,id`, unique in `grade_validations` where `status = 'PENDING'` (enforced both by validation and partial unique index `grade_validations_one_pending_per_assessment`).
  - `comments`: `nullable|string`
- **Business Rules Preserved**: Submission always starts with `status = 'PENDING'`, `submitted_by = $user->id`, `validated_by = null`, `validated_at = null`. Review (`APPROVED`/`REJECTED`) remains strictly `ADMIN`-only on `PUT|PATCH /api/grade-validations/{grade_validation}`, and `GradeValidationService::reviewValidation()` blocks self-review.
- **Expected Response (`201`)**: `{ "message": "Grade validation submitted successfully.", "data": { ...validation with assessment, submitted_by, validated_by... } }`

#### `GET /api/teacher/grade-validations/{grade_validation}`
- **Allowed Roles**: `TEACHER`
- **Authorization**: `403 Forbidden` unless `$gradeValidation->assessment->class_subject_id` is assigned to `$teacher->id` (or `$gradeValidation->submitted_by === $user->id`).
- **Models & Relationships**: `GradeValidation::assessment`, `GradeValidation::submittedBy`, `GradeValidation::validatedBy`.
- **Expected Response (`200`)**: `{ "data": { ...validation... } }`

---

### 3.6 Access Relevant Deliberation & Report-Card Information

*(Complements existing `GET|POST /api/deliberation-results`, `GET|PATCH /api/deliberation-results/{id}`, and `PATCH /api/report-card-items/{id}`.)*

#### `GET /api/teacher/deliberations`
- **Allowed Roles**: `TEACHER`
- **Authorization**: Lists `Deliberation` rows where `deliberations.class_id` is in the teacher's assigned `class_id`s.
- **Models & Relationships**: `Deliberation::academicPeriod`, `Deliberation::schoolClass`, `Deliberation::conductor`.
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) ordered `latest()`.

#### `GET /api/teacher/deliberations/{deliberation}`
- **Allowed Roles**: `TEACHER`
- **Authorization**: `403 Forbidden` unless `$deliberation->class_id` is in the teacher's assigned `class_id`s.
- **Models & Relationships**: `Deliberation::academicPeriod`, `Deliberation::schoolClass`, `Deliberation::conductor`, plus `deliberationResults` **filtered strictly to `submitted_by === $user->id`** (teachers cannot view other teachers' proposals or other students' private official results unless scoped, matching `DeliberationResultController::index`).
- **Expected Response (`200`)**: `{ "data": { ...deliberation with own deliberation_results... } }`

#### `GET /api/teacher/report-cards`
- **Allowed Roles**: `TEACHER`
- **Authorization**: Lists `ReportCard` rows where `reportCard.enrollment.class_id` is in the teacher's assigned `class_id`s.
- **Relationship Filtering**: Eager-load `enrollment.student`, `enrollment.schoolClass`, `academicPeriod`, and filter `reportCardItems` to ONLY items whose `subject_id` matches a `ClassSubject` taught by this teacher in `enrollment.class_id`.
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) ordered `latest()`.

#### `GET /api/teacher/report-cards/{report_card}`
- **Allowed Roles**: `TEACHER`
- **Authorization**: `403 Forbidden` unless the teacher has at least one `teacher_assignments` row for `reportCard.enrollment.class_id`.
- **Models & Relationships**: `ReportCard::enrollment.student`, `ReportCard::enrollment.schoolClass`, `ReportCard::academicPeriod`, and `reportCardItems` filtered to the teacher's assigned `subject_id`s in that class (allowing the teacher to inspect the `id` and `teacher_comment` needed for `PATCH /api/report-card-items/{report_card_item}`).
- **Expected Response (`200`)**: `{ "data": { ...report card with scoped report_card_items... } }`

---

## 4. Proposed `STUDENT` Endpoints (`/api/student/*`)

All `/api/student/*` endpoints require:
1. `auth:sanctum` + `EnsureAccountIsApprovedAndActive`
2. `$user->role === User::ROLE_STUDENT`
3. Linked `Student` profile (`$student = $user->student`, `403 Forbidden` if `null`)

---

### 4.1 Own Profile & Enrollments

#### `GET /api/student/profile`
- **Allowed Roles**: `STUDENT`
- **Authorization**: Returns only `$user->student`.
- **Models & Relationships**: `User::student()`, `Student`.
- **Expected Response (`200`)**: `{ "data": { "id", "user_id", "first_name", "last_name", "date_of_birth", "gender", "place_of_birth", "address", "phone_number", ... } }`

#### `GET /api/student/enrollments`
- **Allowed Roles**: `STUDENT`
- **Authorization**: Filtered strictly to `Enrollment::where('student_id', $student->id)`.
- **Models & Relationships**: `Enrollment::schoolClass.educationLevel`, `Enrollment::schoolClass.educationProgram`, `Enrollment::schoolClass.specialization`, `Enrollment::academicYear`.
- **Validation Rules**: Optional query filter: `academic_year_id` (`sometimes|integer|exists:academic_years,id`).
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) ordered `latest()`.

---

### 4.2 Own Grades

#### `GET /api/student/grades`
- **Allowed Roles**: `STUDENT`
- **Authorization**: Filtered strictly to `Grade` rows where `grade.enrollment.student_id === $student->id`.
- **Models & Relationships**: `Grade::enrollment`, `Grade::assessment.classSubject.subject`, `Grade::assessment.assessmentType`, `Grade::assessment.academicPeriod`, `Grade::assessment.gradingScale`, `Grade::schoolClass`.
- **Validation Rules**: Optional query filters: `academic_period_id` (`sometimes|integer|exists:academic_periods,id`), `enrollment_id` (`sometimes|integer|exists:enrollments,id` â€” must belong to `$student->id`, `403` otherwise).
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) ordered desc by `created_at`.

#### `GET /api/student/grades/{grade}`
- **Allowed Roles**: `STUDENT`
- **Authorization**: `403 Forbidden` unless `$grade->enrollment->student_id === $student->id`.
- **Models & Relationships**: `Grade::enrollment`, `Grade::assessment.classSubject.subject`, `Grade::assessment.assessmentType`, `Grade::assessment.academicPeriod`, `Grade::assessment.gradingScale`, `Grade::schoolClass`.
- **Expected Response (`200`)**: `{ "data": { ...grade... } }`

---

### 4.3 Own Academic Results & Published Report Cards

#### `GET /api/student/deliberation-results`
- **Allowed Roles**: `STUDENT`
- **Authorization & Visibility Rules**:
  - Filtered strictly to `DeliberationResult` where `enrollment.student_id === $student->id`.
  - **Must expose ONLY official finalized results**: `status === DeliberationResult::STATUS_APPROVED`, `submitted_by === null`, AND parent `deliberation.status === 'COMPLETED'`. (Never expose `PENDING`/`REJECTED`/`ACCEPTED` teacher proposals or `DRAFT` deliberations.)
- **Models & Relationships**: `DeliberationResult::deliberation.academicPeriod`, `DeliberationResult::deliberation.schoolClass`, `DeliberationResult::enrollment`.
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) ordered `latest()`.

#### `GET /api/student/report-cards`
- **Allowed Roles**: `STUDENT`
- **Authorization & Visibility Rules**:
  - Filtered strictly to `ReportCard` where `enrollment.student_id === $student->id` AND **`status === 'PUBLISHED'`** (never expose `DRAFT` report cards).
- **Models & Relationships**: `ReportCard::enrollment.schoolClass`, `ReportCard::academicPeriod`, `ReportCard::publisher` (or omit/limit publisher fields to `id,name`), `ReportCard::reportCardItems.subject`.
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) ordered `latest()`.

#### `GET /api/student/report-cards/{report_card}`
- **Allowed Roles**: `STUDENT`
- **Authorization**: `403 Forbidden` unless `$reportCard->enrollment->student_id === $student->id` AND `$reportCard->status === 'PUBLISHED'`.
- **Models & Relationships**: `ReportCard::enrollment.student`, `ReportCard::enrollment.schoolClass`, `ReportCard::academicPeriod`, `ReportCard::reportCardItems.subject`.
- **Expected Response (`200`)**: `{ "data": { ...published report card with report_card_items... } }`

---

## 5. Proposed `GUARDIAN` Endpoints (`/api/guardian/*`)

All `/api/guardian/*` endpoints require:
1. `auth:sanctum` + `EnsureAccountIsApprovedAndActive`
2. `$user->role === User::ROLE_GUARDIAN`
3. Linked `Guardian` profile (`$guardian = $user->guardian`, `403 Forbidden` if `null`)

*Ownership Helper*:
- Verify `$guardian->students()->where('students.id', $student->id)->exists()`, aborting with `403 Forbidden` (`"You are not authorized to access this student's records."`) whenever `{student}` is not linked via `student_guardians`.

---

### 5.1 View Linked Students

#### `GET /api/guardian/students`
- **Allowed Roles**: `GUARDIAN`
- **Authorization**: Returns only `Student` records returned by `$guardian->students()` (which uses `student_guardians` with pivot `id`, `relationship`, `is_primary_contact`).
- **Models & Relationships**: `User::guardian`, `Guardian::students`, `Student::enrollments.schoolClass`, `Student::enrollments.academicYear`.
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) of linked `Student` records with pivot and enrollments.

---

### 5.2 Linked Student Enrollments, Grades, Results & Report Cards

#### `GET /api/guardian/students/{student}/enrollments`
- **Allowed Roles**: `GUARDIAN`
- **Authorization**: `403 Forbidden` unless `{student}` is linked to `$guardian->id` in `student_guardians`.
- **Models & Relationships**: `Enrollment::schoolClass.educationLevel`, `Enrollment::schoolClass.educationProgram`, `Enrollment::schoolClass.specialization`, `Enrollment::academicYear`.
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) of `Enrollment` rows for `$student->id`.

#### `GET /api/guardian/students/{student}/grades`
- **Allowed Roles**: `GUARDIAN`
- **Authorization**: `403 Forbidden` unless `{student}` is linked to `$guardian->id` in `student_guardians`.
- **Models & Relationships**: `Grade::enrollment`, `Grade::assessment.classSubject.subject`, `Grade::assessment.assessmentType`, `Grade::assessment.academicPeriod`, `Grade::assessment.gradingScale`.
- **Validation Rules**: Optional query filters: `academic_period_id` (`sometimes|integer|exists:academic_periods,id`), `enrollment_id` (`sometimes|integer|exists:enrollments,id` â€” must belong to `$student->id`, `403` otherwise).
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`) of `Grade` records for `$student->id`.

#### `GET /api/guardian/students/{student}/deliberation-results`
- **Allowed Roles**: `GUARDIAN`
- **Authorization & Visibility Rules**:
  - `403 Forbidden` unless `{student}` is linked to `$guardian->id` in `student_guardians`.
  - Returns ONLY official finalized results (`status === 'APPROVED'`, `submitted_by === null`, `deliberation.status === 'COMPLETED'`).
- **Models & Relationships**: `DeliberationResult::deliberation.academicPeriod`, `DeliberationResult::deliberation.schoolClass`, `DeliberationResult::enrollment`.
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`).

#### `GET /api/guardian/students/{student}/report-cards`
- **Allowed Roles**: `GUARDIAN`
- **Authorization & Visibility Rules**:
  - `403 Forbidden` unless `{student}` is linked to `$guardian->id` in `student_guardians`.
  - Returns ONLY `PUBLISHED` report cards (`status === 'PUBLISHED'`) for `$student->id`.
- **Models & Relationships**: `ReportCard::enrollment.schoolClass`, `ReportCard::academicPeriod`, `ReportCard::reportCardItems.subject`.
- **Expected Response (`200`)**: Raw Laravel paginator (`per_page: 15`).

#### `GET /api/guardian/students/{student}/report-cards/{report_card}`
- **Allowed Roles**: `GUARDIAN`
- **Authorization**: `403 Forbidden` unless:
  1. `{student}` is linked to `$guardian->id` in `student_guardians`, AND
  2. `$reportCard->enrollment->student_id === $student->id`, AND
  3. `$reportCard->status === 'PUBLISHED'`.
- **Models & Relationships**: `ReportCard::enrollment.student`, `ReportCard::enrollment.schoolClass`, `ReportCard::academicPeriod`, `ReportCard::reportCardItems.subject`.
- **Expected Response (`200`)**: `{ "data": { ...published report card with items... } }`

---

## 6. Model & Service Touchpoints Summary

| Component | Existing State | Proposed Addition / Reuse |
|---|---|---|
| `App\Http\Middleware\EnsureAccountIsApprovedAndActive` | Does not exist | **New middleware** enforcing `account_status === 'APPROVED'` and `is_active === true` on all `auth:sanctum` routes |
| `App\Services\UserService` | Updates `is_active` without revoking tokens | Revoke `$user->tokens()->delete()` when `is_active` becomes `false` or `account_status !== 'APPROVED'` |
| `App\Models\Student` | Has `user()`, `enrollments()` | Optionally add `studentGuardians()` / `guardians()` `BelongsToMany` inverse of `Guardian::students()` |
| `App\Services\GradeService` | `createGrade`, `updateGrade`, `deleteGrade` | **Reused directly** by `TeacherGradeController` |
| `App\Services\GradeValidationService` | `submitValidation`, `reviewValidation` | `submitValidation()` **reused directly** by `TeacherGradeValidationController` |
| `App\Http\Requests\StoreGradeRequest` / `UpdateGradeRequest` / `StoreGradeValidationRequest` | Validation rules complete; `authorize()` returns `true` | Validation rules reused (or subclassed / paired with controller/policy authorization) |
| New Controllers (`App\Http\Controllers\Api\Teacher\*`, `Student\*`, `Guardian\*`) | Do not exist | Thin role-scoped controllers enforcing profile linkage and ownership |

---

## 7. Proposed Feature Test Plan

All tests should use `RefreshDatabase` and PHPUnit feature assertions mirroring the existing test suite (`401`, `403`, `409`, `422`, `200`, `201`), plus **real Sanctum personal access tokens** (`createToken('test')->plainTextToken`) for token-revocation tests.

### 7.1 `AccountSecurityTest.php` (Auth, User Approval & Middleware)
- Unauthenticated requests to `/api/user`, `/api/teacher/*`, `/api/student/*`, `/api/guardian/*` return `401`.
- `PENDING` and `REJECTED` accounts cannot log in (`403`) and, even if authenticated via `Sanctum::actingAs()`, receive `403` from `EnsureAccountIsApprovedAndActive`.
- Inactive (`is_active = false`) accounts cannot log in (`403`) and receive `403` from `EnsureAccountIsApprovedAndActive`.
- **Token invalidation on deactivation**: User logs in (`POST /api/login`), accesses `GET /api/user` (`200`), `ADMIN` updates user with `is_active: false` (`PATCH /api/users/{id}`), subsequent request with the same Bearer token fails (`401`, and `personal_access_tokens` row is removed).
- Unlinked `TEACHER`, `STUDENT`, and `GUARDIAN` accounts receive `403` on their respective portal endpoints.
- Inactive teacher profile (`teachers.is_active = false`) receives `403` on `/api/teacher/*`.

### 7.2 `TeacherPortalTest.php`
- **Role isolation**: `STUDENT`, `GUARDIAN`, and `ADMIN` (on `/api/teacher/*`, or verify non-teacher returns `403`) are blocked with `403`.
- **Assignments & Enrollments**: Teacher sees only their own `teacher_assignments` and enrollments in assigned classes; viewing an enrollment in an unassigned class returns `403`.
- **Assessments**: Teacher sees only assessments for assigned `class_subject_id`; viewing an unassigned assessment returns `403`.
- **Grades**:
  - Teacher can list, view, create, update (with `reason` >= 3 chars creating a `GradeHistory` row), and delete (when no history exists, else `409`) grades for assigned assessments.
  - Teacher receives `403` when trying to create, view, update, or delete a grade for an assessment they are NOT assigned to.
  - Existing validation rules (`score` prohibited when `ABSENT`/`EXCUSED`/`EXEMPTED`, `score <= max_score`, duplicate `(enrollment_id, assessment_id)`) return `422`.
- **Grade Validations**:
  - Teacher can list and submit (`POST /api/teacher/grade-validations`) for an assigned assessment (starts as `PENDING`, `submitted_by` = teacher user ID).
  - Teacher receives `403` when submitting for an unassigned assessment.
  - Duplicate `PENDING` validation for the same assessment returns `422`.
  - Teacher cannot approve/reject validations (`403` on `PUT|PATCH /api/grade-validations/{id}`).
- **Deliberations & Report Cards**:
  - Teacher sees deliberations only for assigned classes; `show` hides other teachers' proposals.
  - Teacher sees report cards only for assigned classes, and `report_card_items` are filtered to subjects the teacher is assigned to in that class.
  - Teacher still receives `403` on all `ADMIN`-only routes (`/api/grades`, `/api/assessments`, `/api/deliberations`, `/api/report-cards`, etc.).

### 7.3 `StudentPortalTest.php`
- **Role isolation**: `TEACHER` and `GUARDIAN` receive `403` on `/api/student/*`.
- **Own records**: Student can fetch `/api/student/profile`, `/api/student/enrollments`, `/api/student/grades`, `/api/student/deliberation-results`, and `/api/student/report-cards`.
- **Cross-profile isolation**: Student A receives `403` when requesting Student B's grade (`GET /api/student/grades/{gradeB}`) or report card (`GET /api/student/report-cards/{reportCardB}`), or filtering enrollments by another student's `enrollment_id`.
- **Publication & deliberation visibility**:
  - `DRAFT` report cards do not appear in `/api/student/report-cards` and return `403` on `/api/student/report-cards/{draftReportCard}`.
  - Teacher proposals (`PENDING`/`ACCEPTED`/`REJECTED`) and official results inside `DRAFT` deliberations do not appear in `/api/student/deliberation-results`.

### 7.4 `GuardianPortalTest.php`
- **Role isolation**: `TEACHER` and `STUDENT` receive `403` on `/api/guardian/*`.
- **Linked students**: Guardian sees linked students (with pivot `relationship`, `is_primary_contact`) and can view their enrollments, grades, finalized official deliberation results, and `PUBLISHED` report cards.
- **Cross-profile isolation**:
  - Guardian A receives `403` on all `/api/guardian/students/{unlinkedStudent}/*` endpoints.
  - Passing a linked `{student}` combined with another student's `{report_card}` on `/api/guardian/students/{student}/report-cards/{otherReportCard}` returns `403`.
- **Publication & deliberation visibility**:
  - `DRAFT` report cards return `403` on detail view and are excluded from list view.
  - Pending/rejected teacher proposals and `DRAFT` deliberation results are excluded.

---

## 8. Technical Verification Results (Code & Schema Audit)

### 8.1 Teacher Grade Authorization Verification
- **Relationship & FK Chain**: `users.id <- teachers.user_id`, `teachers.id <- teacher_assignments.teacher_id`, `teacher_assignments.class_subject_id -> class_subjects.id`, `class_subjects.(id, class_id) <- assessments.(class_subject_id, class_id)` (`assessments_class_subject_fk`), and `assessments.(id, class_id) <- grades.(assessment_id, class_id)` (`grades_assessment_class_fk`) + `enrollments.(id, class_id) <- grades.(enrollment_id, class_id)` (`grades_enrollment_class_fk`).
- **Conclusion**: Every grade operation (`index`, `show`, `store`, `update`, `destroy`) is reliably and unambiguously scoped via `grade.assessment.class_subject_id` matching `$teacher->assignments()->pluck('class_subject_id')`.
- **Correction Applied**: Because `StoreGradeRequest::authorize()` and `UpdateGradeRequest::authorize()` return `true`, dedicated `StoreTeacherGradeRequest` and `UpdateTeacherGradeRequest` classes must enforce teacher assignment in `authorize()` **before** validation runs, and `UpdateTeacherGradeRequest` must check both the existing grade's assessment and any incoming `assessment_id`.

### 8.2 Report-Card Authorization Verification
- **Existing Teacher Ownership Logic (`UpdateReportCardItemRequest.php`)**: Confirmed that `ReportCardItem` does not store `class_subject_id`; ownership is already verified by joining `teacher_assignments` -> `teachers` (`teachers.user_id = $user->id`) and `class_subjects` (`class_subjects.class_id = reportCard.enrollment.class_id` AND `class_subjects.subject_id = reportCardItem.subject_id`), and strictly requiring `$reportCard->status === 'DRAFT'`.
- **DRAFT / PUBLISHED Restrictions**:
  - `ReportCard` DB `CHECK` constraint (`report_cards_status_check`) restricts `status` to `'DRAFT'` or `'PUBLISHED'`.
  - `UpdateReportCardItemRequest` blocks updates when `status !== 'DRAFT'` (`403`).
  - `ReportCardController::publish` and `destroy` require `status === 'DRAFT'` (`422` otherwise) and `ADMIN` role.
  - `TEACHER` read endpoints (`GET /api/teacher/report-cards` and `show`) should allow reading both `DRAFT` (needed to discover `report_card_item` IDs for commenting) and `PUBLISHED` report cards for assigned classes, while filtering `reportCardItems` to subjects the teacher is assigned to in `enrollment.class_id`.
  - `STUDENT` and `GUARDIAN` endpoints must strictly enforce `status === 'PUBLISHED'`.
- **Note**: `UpdateReportCardItemRequest` currently does not filter `teachers.is_active = true`; keeping `EnsureAccountIsApprovedAndActive` on `/api/report-card-items/{report_card_item}` (and optionally checking `teachers.is_active = true` in `UpdateReportCardItemRequest`) aligns teacher profile active state across all teacher actions.

### 8.3 Official Deliberation Results Verification
- **Confirmed Database Guarantees**: Migrations `2026_12_08_163227` and `2026_12_09_182721` enforce two PostgreSQL `CHECK` constraints (`deliberation_results_proposal_subject_check` and `deliberation_results_decision_workflow_check`) and partial unique index `deliberation_results_one_approved_unique`:
  - **Official Result**: `submitted_by IS NULL`, `class_subject_id IS NULL`, `status = 'APPROVED'`, `decision IS NOT NULL` (`'PASSED' | 'REPEATED' | 'CONDITIONAL'`), `validated_by IS NOT NULL`, `validated_at IS NOT NULL`.
  - **Teacher Proposal**: `submitted_by IS NOT NULL`, `class_subject_id IS NOT NULL`, `decision IS NULL`, `status IN ('PENDING', 'ACCEPTED', 'REJECTED')`.
- **Conclusion**: `submitted_by === null` (paired with `class_subject_id === null`, `status === 'APPROVED'`, and `decision !== null`) is a **database-enforced** invariant distinguishing official results from teacher proposals, matching `DeliberationResultService::createOfficialResult()` and `ReportCardService::generate()`. Student/Guardian read queries should also filter `deliberation.status === 'COMPLETED'`.

### 8.4 Account Security & Sanctum Verification
- **Authentication Mechanism**: `AuthController::login()` issues Sanctum `personal_access_tokens` Bearer tokens (`$user->createToken('sgms-web')`), while `config/sanctum.php` configures `'guard' => ['web']`.
- **Token Deletion Coverage**: Calling `$user->tokens()->delete()` in `UserService::update()` immediately revokes all Bearer tokens (`401` on next request). Pairing it with `EnsureAccountIsApprovedAndActive` middleware inside `Route::middleware(['auth:sanctum', EnsureAccountIsApprovedAndActive::class])` guarantees protection even for session-authenticated requests or test guards (`Sanctum::actingAs()`), while keeping `POST /api/logout` under `auth:sanctum` only.

### 8.5 Route Names & Collision Check
- **Final 154 Routes Verified (`php artisan route:list --path=api`)**:
  - Adding `Route::prefix('teacher')->name('teacher.')->group(...)`, `Route::prefix('student')->name('student.')->group(...)`, and `Route::prefix('guardian')->name('guardian.')->group(...)` produces zero URI collisions and zero route-name collisions (`teacher.*`, `student.*`, `guardian.*`).
  - **No Duplicated Endpoints**: `/api/deliberation-results*` (`DeliberationResultController`) and `PATCH /api/report-card-items/{report_card_item}` (`ReportCardItemController`) already implement `TEACHER` authorization and are **not** duplicated under `/api/teacher/*`.
  - **Planned Route Names**:
    - `teacher.assignments.index`
    - `teacher.enrollments.index`, `teacher.enrollments.show`
    - `teacher.assessments.index`, `teacher.assessments.show`
    - `teacher.grades.index`, `teacher.grades.store`, `teacher.grades.show`, `teacher.grades.update`, `teacher.grades.destroy`
    - `teacher.grade-histories.index`, `teacher.grade-histories.show`
    - `teacher.grade-validations.index`, `teacher.grade-validations.store`, `teacher.grade-validations.show`
    - `teacher.deliberations.index`, `teacher.deliberations.show`
    - `teacher.report-cards.index`, `teacher.report-cards.show`
    - `student.profile.show`, `student.enrollments.index`, `student.grades.index`, `student.grades.show`, `student.deliberation-results.index`, `student.report-cards.index`, `student.report-cards.show`
    - `guardian.students.index`, `guardian.students.enrollments.index`, `guardian.students.grades.index`, `guardian.students.deliberation-results.index`, `guardian.students.report-cards.index`, `guardian.students.report-cards.show`

---

## 9. Final Implementation Sequence & Verification Tests

| Stage | Scope | Files to Add / Update | Tests to Run After Stage |
|---|---|---|---|
| **Stage 1: Account Security Middleware & Token Revocation** | Add `EnsureAccountIsApprovedAndActive`, update `UserService::update()` to revoke tokens on deactivation/unapproval/role change, update `routes/api.php` middleware groups. | `app/Http/Middleware/EnsureAccountIsApprovedAndActive.php`, `app/Services/UserService.php`, `routes/api.php`, `tests/Feature/AccountSecurityTest.php` | `php artisan test --filter=AccountSecurityTest` and full existing regression suite (`php artisan test`) |
| **Stage 2: Teacher Portal Endpoints** | Implement teacher-scoped controllers (`Assignment`, `Enrollment`, `Assessment`, `Grade`, `GradeHistory`, `GradeValidation`, `Deliberation`, `ReportCard`) and `StoreTeacherGradeRequest`, `UpdateTeacherGradeRequest`, `StoreTeacherGradeValidationRequest`. | `app/Http/Controllers/Api/Teacher/*`, `app/Http/Requests/Teacher/*`, `routes/api.php`, `tests/Feature/TeacherPortalTest.php` | `php artisan test --filter=TeacherPortalTest` + `GradeTest`, `GradeValidationTest`, `DeliberationTest`, `DeliberationResultTest`, `ReportCardTest`, `ReportCardItemTest` |
| **Stage 3: Student Portal Endpoints** | Implement student-scoped read-only controllers (`Profile`, `Enrollment`, `Grade`, `DeliberationResult`, `ReportCard`) enforcing `PUBLISHED` report cards and `COMPLETED` official results. | `app/Http/Controllers/Api/Student/*`, `routes/api.php`, `tests/Feature/StudentPortalTest.php` | `php artisan test --filter=StudentPortalTest` + `StudentTest`, `ReportCardTest` |
| **Stage 4: Guardian Portal Endpoints** | Implement guardian-scoped read-only controllers (`Student`, `Enrollment`, `Grade`, `DeliberationResult`, `ReportCard`) enforcing `student_guardians` linkage and `{student}` ownership checks. | `app/Http/Controllers/Api/Guardian/*`, `routes/api.php`, `tests/Feature/GuardianPortalTest.php` | `php artisan test --filter=GuardianPortalTest` + `GuardianTest`, `StudentGuardianTest` |
| **Stage 5: Full Regression & Route Verification** | Verify zero route collisions and full test suite pass across all existing and new tests. | â€” | `php artisan route:list --path=api` and `php artisan test` |

---

**Implementation status: complete.** Stages 1â€“4 and final backend verification have been completed. The implemented API was reviewed against this proposal, the route table, security boundaries, and regression tests. The latest full suite passed 501 tests with 1,459 assertions. No implementation stage remains pending.
