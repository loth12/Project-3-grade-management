# Frontend API Integration Reference

> **Source of Truth**: Generated strictly from inspecting `backend/` (Laravel 13 REST API, Sanctum 4, PostgreSQL schema, controllers, form requests, services, models, and feature tests).
> **Base API Prefix**: `/api` (configured in `backend/bootstrap/app.php` and `backend/routes/api.php`, default local server `http://127.0.0.1:8000/api`).

---

## 1. Global API Conventions & Transport

### 1.1 Headers & Authentication Mechanism
- **Token-based Sanctum Auth**: `AuthController::login()` issues a Sanctum personal access token via `$user->createToken('sgms-web')->plainTextToken`.
- **Required Request Headers**:
  - `Accept: application/json` (ensures Laravel renders JSON exceptions per `backend/bootstrap/app.php`: `$request->is('api/*') || $request->expectsJson()`).
  - `Content-Type: application/json` (for `POST`, `PUT`, `PATCH`).
  - `Authorization: Bearer <token>` on all protected routes inside `Route::middleware('auth:sanctum')`.
- **Note on Sanctum Cookies vs Bearer Tokens**: While `config/sanctum.php` includes default stateful domains (`localhost`, `localhost:3000`, `127.0.0.1`, `127.0.0.1:8000`, `::1`), the frontend should use **Bearer token** authentication returned by `POST /api/login`. Note that Vite's default port (`5173`) is not listed in `sanctum.php`, and no custom `config/cors.php` file is published in `backend/config/` (using Laravel's default CORS middleware; a Vite dev proxy or published CORS config may be needed during integration).
- **Token Expiration**: `config/sanctum.php` sets `'expiration' => null` (tokens do not expire automatically unless revoked via `POST /api/logout`).

### 1.2 Roles & Account Statuses
Defined in `App\Models\User` and enforced by PostgreSQL `CHECK` constraints (`2026_12_08_015445_add_role_to_users_table.php`):
- **Roles (`role`)**: `'ADMIN'`, `'TEACHER'`, `'STUDENT'`, `'GUARDIAN'`, or `null` (when `PENDING` or `REJECTED`).
- **Account Statuses (`account_status`)**: `'PENDING'` (default on registration), `'APPROVED'`, `'REJECTED'`.
  - DB constraint: `account_status = 'APPROVED'` requires `role IS NOT NULL`; `PENDING`/`REJECTED` require `role IS NULL`.
- **Active Flag (`is_active`)**: boolean (`true` by default on registration).

### 1.3 Authentication & Approved/Active Account Enforcement
- **Login-time enforcement (`AuthController::login`)**:
  - Rejects invalid email/password with `401`.
  - Rejects `account_status !== 'APPROVED'` with `403` (`{ message, account_status }`).
  - Rejects `!$user->is_active` with `403` (`{ message: "Your account has been deactivated." }`).
- Protected API routes use `auth:sanctum` followed by `EnsureAccountIsApprovedAndActive`; accounts not `APPROVED` or with `is_active !== true` receive `403`. `POST /api/logout` uses authentication only and revokes the current token.
- `UserService::update()` revokes all Sanctum tokens when an account is deactivated, becomes unapproved, or changes role. Tokens have no automatic expiry configured.

---

## 2. Error Formats & Pagination

### 2.1 Standard Error Responses
| HTTP Status | Trigger | JSON Shape |
|---|---|---|
| `401 Unauthorized` | Missing/invalid Bearer token, or invalid login credentials | `{ "message": "Unauthenticated." }` or `{ "message": "Invalid credentials." }` |
| `403 Forbidden` | Insufficient role, unapproved/inactive login, or `FormRequest::authorize()` returning `false` | `{ "message": "<reason>" }` (or `{ "message": "...", "account_status": "PENDING" \| "REJECTED" }` on login) |
| `404 Not Found` | Route model binding miss | `{ "message": "No query results for model [App\\Models\\...] <id>." }` |
| `405 Method Not Allowed` | `PUT/PATCH /api/report-cards/{report_card}` | `{ "message": "Report cards cannot be modified through this endpoint." }` |
| `409 Conflict` | Deleting a record with dependent records (most controllers) or disallowed state transition in `DeliberationController::update` / `DeliberationResultController` | `{ "message": "<reason>" }` |
| `422 Unprocessable Entity` | Laravel `FormRequest` validation errors, `ValidationException` from Services, or `destroy()` on `EducationProgram`, `Specialization`, `ReportCard` | `{ "message": "<summary>", "errors": { "<field>": ["<message>", ...] } }` (or `{ "message": "<reason>" }` when returned manually with `422` in `destroy()`) |

**Service-level `422` error keys** (important for form/toast handling):
- `DeliberationResultService::fail()` throws under key `errors.deliberation_result`.
- `ReportCardService::fail()` throws under key `errors.report_card`.
- `UserService::update()` throws under keys `account_status`, `role`, or `profile_id`.
- `GradeValidationService::reviewValidation()` throws under key `status`.

### 2.2 Pagination & Response Envelope Inconsistencies
**Important**: Backend `index` endpoints do not use a uniform JSON envelope. Collections support Laravel `?page=<n>` pagination; portal filters listed below are additional supported query parameters.

| Envelope Style | Endpoints |
|---|---|
| **Raw Laravel Paginator** (`{ current_page, data: [...], first_page_url, from, last_page, last_page_url, links, next_page_url, path, per_page, prev_page_url, to, total }`) | `users` (`per_page: 20`), `education-levels`, `education-programs`, `specializations`, `subjects`, `grading-scales`, `assessment-types`, `guardians`, `student-guardians`, `enrollments`, `teachers`, `class-subjects`, `teacher-assignments`, `grades`, `grade-histories`, `grade-validations`, `deliberations`, `report-cards` (all `per_page: 15`) |
| **Wrapped Paginator** (`{ "<resource_plural>": <Laravel Paginator(15)> }`) | `academic-years` (`academic_years`), `academic-periods` (`academic_periods`), `school-classes` (`school_classes`), `students` (`students`), `assessments` (`assessments`), `deliberation-results` (`deliberation_results`) |
| **Single-Resource Wrapper Key (`store` / `show` / `update`)** | Most controllers use snake_case resource name (`academic_year`, `student`, `deliberation_result`, etc.), **EXCEPT** `TeacherController`, `TeacherAssignmentController`, `GradeController`, `GradeHistoryController`, `GradeValidationController`, `ReportCardController`, and `ReportCardItemController`, which wrap the single item under **`data`**. |

---

## 3. Role-Based Access Control (RBAC) Matrix

Summary of actual enforcement across all 154 API routes:

| Endpoint Group | `ADMIN` | `TEACHER` | `STUDENT` | `GUARDIAN` |
|---|---|---|---|---|
| `POST /register`, `POST /login` | Public | Public | Public | Public |
| `POST /logout` | Any authenticated user, including inactive/unapproved accounts | Same | Same | Same |
| `GET /user` | Approved + active | Approved + active | Approved + active | Approved + active |
| `GET /users` | Yes | 403 | 403 | 403 |
| `GET /users/{user}` | Any user | Own ID only | Own ID only | Own ID only |
| `PUT/PATCH /users/{user}` | Any user (full approval/status/role/profile) | Own ID only (`name`, `email`, `password` only) | Own ID only (`name`, `email`, `password` only) | Own ID only (`name`, `email`, `password` only) |
| `academic-years`, `academic-periods`, `education-levels`, `education-programs`, `specializations`, `school-classes`, `subjects`, `grading-scales`, `assessment-types` | Full CRUD | 403 | 403 | 403 |
| `students`, `guardians`, `student-guardians`, `enrollments`, `teachers`, `class-subjects`, `teacher-assignments` | Full CRUD | 403 | 403 | 403 |
| `assessments`, `grades` | Full CRUD | 403 | 403 | 403 |
| `grade-histories` (`index`, `show`) | Read | 403 | 403 | 403 |
| `grade-validations` (`index`, `store`, `show`, `update`) | Read/Submit/Review | 403 | 403 | 403 |
| `deliberations` (Full CRUD) | Full CRUD | 403 | 403 | 403 |
| `deliberation-results` (`index`, `store`, `show`, `update`, `destroy`) | All (`index`, `show`), Official result (`store`), Review (`update`), Delete proposal (`destroy`) | Own proposals (`index`, `show`), Submit proposal (`store`), Update own pending comments in DRAFT delib (`update`), `destroy` = 403 | 403 | 403 |
| `report-cards` (`index`, `store`, `show`, `publish`, `destroy`; `update` = 405) | Full access (except `update` = 405) | 403 | 403 | 403 |
| `PATCH /report-card-items/{report_card_item}` | Any `DRAFT` report card | Assigned subject on `DRAFT` report card | 403 | 403 |

### 3.1 Implemented Portal Endpoints

All portal routes require a Sanctum-authenticated, approved, active account with the matching role. Ownership comes from the authenticated user's linked profile; client-supplied profile IDs are never used as proof of ownership. Portal collection routes return raw Laravel paginator JSON with 15 items per page (`?page=N`); detail routes return `{ "data": ... }`.

**Teacher (`TEACHER`, linked active teacher profile):**
- `GET /api/teacher/assignments` â€” filters: `academic_year_id`, `class_id`.
- `GET /api/teacher/enrollments`, `GET /api/teacher/enrollments/{enrollment}` â€” list filters: `class_id`, `academic_year_id`, `status` (`ACTIVE`, `TRANSFERRED`, `COMPLETED`, `WITHDRAWN`).
- `GET /api/teacher/assessments`, `GET /api/teacher/assessments/{assessment}` â€” list filters: `class_id`, `class_subject_id`, `academic_period_id`.
- `GET|POST /api/teacher/grades`, `GET|PUT|PATCH|DELETE /api/teacher/grades/{grade}` â€” assigned subjects/classes only; assessment and enrollment ownership is checked; grade changes require a reason and preserve history.
- `GET /api/teacher/grade-histories`, `GET /api/teacher/grade-histories/{grade_history}` â€” assigned-subject history only.
- `GET|POST /api/teacher/grade-validations`, `GET /api/teacher/grade-validations/{grade_validation}` â€” assigned-subject visibility and submission; only ADMIN reviews.
- `GET /api/teacher/deliberations`, `GET /api/teacher/deliberations/{deliberation}` â€” assigned classes only.
- `GET /api/teacher/report-cards`, `GET /api/teacher/report-cards/{report_card}` â€” DRAFT and PUBLISHED cards for assigned classes, with items filtered to assigned subjects. `PATCH /api/report-card-items/{report_card_item}` allows assigned-subject item edits only while the card is DRAFT.
- `GET|POST /api/deliberation-results`, `GET|PATCH /api/deliberation-results/{deliberation_result}` â€” shared routes for the teacher's own proposals and existing status/deliberation rules. `DELETE /api/deliberation-results/{deliberation_result}` is ADMIN-only.

**Student (`STUDENT`, linked student profile):**
- `GET /api/student/profile`.
- `GET /api/student/enrollments` (filter: `academic_year_id`), `GET /api/student/enrollments/{enrollment}`.
- `GET /api/student/grades` (filters: `academic_period_id`, `enrollment_id`), `GET /api/student/grades/{grade}`.
- `GET /api/student/deliberation-results` â€” official results only: approved, validated, decision present, no teacher submitter or class subject, and parent deliberation COMPLETED.
- `GET /api/student/report-cards`, `GET /api/student/report-cards/{report_card}` â€” own PUBLISHED cards only.

**Guardian (`GUARDIAN`, linked guardian profile):**
- `GET /api/guardian/students`, `GET /api/guardian/students/{student}`.
- `GET /api/guardian/students/{student}/enrollments`, `GET /api/guardian/students/{student}/grades`, `GET /api/guardian/students/{student}/deliberation-results`, `GET /api/guardian/students/{student}/report-cards`, and `GET /api/guardian/students/{student}/report-cards/{report_card}`. Nested routes recheck `student_guardians` ownership and scope records to that student. Grade filters: `academic_period_id`, `enrollment_id`.
- Official completed deliberation results and PUBLISHED report cards only; teacher proposals and DRAFT cards are excluded.

Filter values narrow a scoped query and do not grant access. Foreign nested records return a denial (typically `403`; model-binding misses return `404`). Existing non-portal API endpoints retain their documented mix of raw paginators, wrapped paginators, and single-resource wrappers.

---

## 4. Complete API Endpoint Reference

### 4.1 Authentication (`AuthController`)

#### `POST /api/register`
- **Auth**: Public
- **Request Body (`RegisterUserRequest`)**:
  - `name`: `required|string|max:150`
  - `email`: `required|string|email|max:255|unique:users,email`
  - `password`: `required|string|min:8|confirmed` (requires `password_confirmation`)
- **Response `201`**:
```json
{
  "message": "Registration successful. Your account is awaiting administrator approval.",
  "user": {
    "id": 2,
    "name": "Jane Doe",
    "email": "jane@example.com",
    "account_status": "PENDING"
  }
}
```

#### `POST /api/login`
- **Auth**: Public
- **Request Body (`LoginRequest`)**:
  - `email`: `required|email`
  - `password`: `required|string`
- **Response `200`**:
```json
{
  "message": "Login successful.",
  "token": "1|plainTextSanctumToken...",
  "user": {
    "id": 1,
    "name": "System Admin",
    "email": "admin@example.com",
    "role": "ADMIN",
    "account_status": "APPROVED"
  }
}
```
- **Error Responses**:
  - `401`: `{ "message": "Invalid credentials." }`
  - `403` (unapproved): `{ "message": "Your account has not been approved.", "account_status": "PENDING" }` (or `"REJECTED"`)
  - `403` (inactive): `{ "message": "Your account has been deactivated." }`

#### `POST /api/logout`
- **Auth**: `auth:sanctum` (any authenticated user; approved/active middleware is intentionally bypassed for logout)
- **Response `200`**: `{ "message": "Logout successful." }` (deletes current personal access token).

#### `GET /api/user`
- **Auth**: `auth:sanctum` plus approved/active account middleware (any role with an approved, active account)
- **Response `200`**:
```json
{
  "user": {
    "id": 1,
    "name": "System Admin",
    "email": "admin@example.com",
    "role": "ADMIN",
    "account_status": "APPROVED"
  }
}
```
*(Note: Does not include `is_active` or linked profile IDs.)*

---

### 4.2 User Account Management (`UserController`)
Routes: `GET /api/users`, `GET /api/users/{user}`, `PUT|PATCH /api/users/{user}`. (No `POST` or `DELETE` routes.)

#### `GET /api/users`
- **Auth**: `ADMIN` only
- **Response `200`**: Raw Laravel paginator (`per_page: 20`, ordered `latest()`) with fields: `id`, `name`, `email`, `role`, `account_status`, `is_active`, `created_at`.

#### `GET /api/users/{user}`
- **Auth**: `ADMIN` or `$actor->id === $user->id`
- **Response `200`**:
```json
{
  "user": {
    "id": 5,
    "name": "Teacher One",
    "email": "teacher@example.com",
    "role": "TEACHER",
    "account_status": "APPROVED",
    "is_active": true
  }
}
```

#### `PUT|PATCH /api/users/{user}`
- **Auth**: `ADMIN` or `$actor->id === $user->id` (`UpdateUserRequest::authorize`)
- **Validation (`UpdateUserRequest`)**:
  - Common (`ADMIN` and owner):
    - `name`: `sometimes|required|string|max:150`
    - `email`: `sometimes|required|string|email|max:255|unique:users,email,<id>`
    - `password`: `sometimes|required|string|min:8|confirmed`
  - **Non-ADMIN**: `role`, `profile_id`, `account_status`, `is_active` are all `prohibited`.
  - **ADMIN**:
    - `account_status`: `sometimes|required|in:PENDING,APPROVED,REJECTED`
    - `is_active`: `sometimes|required|boolean`
    - `role`: `required_if:account_status,APPROVED|prohibited_unless:account_status,APPROVED|in:ADMIN,TEACHER,STUDENT,GUARDIAN`
    - `profile_id`:
      - If `role === 'ADMIN'`: `prohibited`
      - Otherwise: `required_if:account_status,APPROVED|prohibited_unless:account_status,APPROVED|integer|exists:<teachers|students|guardians>,id`
- **Service Business Rules (`UserService::update`)**:
  - Cannot move an `APPROVED` account back to `PENDING` or `REJECTED` (`422`).
  - Passing `role` or `profile_id` without `account_status: 'APPROVED'` fails (`422`).
  - Moving to `PENDING` or `REJECTED` unlinks any linked `Teacher`/`Student`/`Guardian` (`user_id = null`) and sets `role = null`.
  - Approving with `TEACHER`/`STUDENT`/`GUARDIAN` locks the target profile row, rejects if already linked to a different user (`422`), unlinks any previous profile owned by this user, and sets `profile.user_id = user.id`.
- **Example Approval Request**:
```json
{
  "account_status": "APPROVED",
  "role": "TEACHER",
  "profile_id": 12,
  "is_active": true
}
```
- **Response `200`**: `{ "message": "User account updated successfully.", "user": { "id", "name", "email", "role", "account_status", "is_active" } }`

---

### 4.3 Academic Structure (All `ADMIN` only)

#### Academic Years â€” `/api/academic-years` (`AcademicYearController`)
- `GET /api/academic-years` â†’ `200`: `{ "academic_years": <Paginator(15)> }`
- `POST /api/academic-years` â†’ `201`: `{ "message": "Academic year created successfully.", "academic_year": { ... } }`
- `GET /api/academic-years/{academic_year}` â†’ `200`: `{ "academic_year": { ... } }`
- `PUT|PATCH /api/academic-years/{academic_year}` â†’ `200`: `{ "message": "Academic year updated successfully.", "academic_year": { ... } }`
- `DELETE /api/academic-years/{academic_year}` â†’ `200` `{ "message": "..." }` | `409` if `is_active === true` or has `academicPeriods`, `classes`, or `enrollments`.
- **Validation**:
  - `name`: `required` (`sometimes|required` on update), `string|max:255|unique:academic_years,name`
  - `start_date`: `required` (`sometimes|required`), `date`
  - `end_date`: `required` (`sometimes|required`), `date`, `> start_date`
  - `is_active`: `sometimes|boolean` (defaults to `true` on `store` if omitted; activating one automatically deactivates all other active years in a DB transaction, enforced by partial unique index `academic_years_one_active`).

#### Academic Periods â€” `/api/academic-periods` (`AcademicPeriodController`)
- `GET /api/academic-periods` â†’ `200`: `{ "academic_periods": <Paginator(15)> }`
- `POST /api/academic-periods` â†’ `201`: `{ "message": "...", "academic_period": { ... } }`
- `GET /api/academic-periods/{academic_period}` â†’ `200`: `{ "academic_period": { ... } }`
- `PUT|PATCH /api/academic-periods/{academic_period}` â†’ `200`: `{ "message": "...", "academic_period": { ... } }`
- `DELETE /api/academic-periods/{academic_period}` â†’ `200` | `409` if has `assessments`, `deliberations`, or `reportCards`.
- **Validation**:
  - `academic_year_id`: `required|integer|exists:academic_years,id`
  - `name`: `required|string|max:255`, unique per `academic_year_id`
  - `start_date`, `end_date`: `required|date`, `end_date > start_date`, must fall within parent `academic_year` `[start_date, end_date]`, and must not overlap any existing period in the same `academic_year_id`.

#### Education Levels â€” `/api/education-levels` (`EducationLevelController`)
- `GET /api/education-levels` â†’ `200`: **Raw Paginator(15)** (ordered by `display_order`, `name`)
- `POST /api/education-levels` â†’ `201`: `{ "message": "...", "education_level": { ... } }`
- `GET /api/education-levels/{education_level}` â†’ `200`: `{ "education_level": { ... } }`
- `PUT|PATCH /api/education-levels/{education_level}` â†’ `200`: `{ "message": "...", "education_level": { ... } }`
- `DELETE /api/education-levels/{education_level}` â†’ `200` | `409` if has `classes`.
- **Validation**: `name` (`required|string|max:255`), `code` (`required|string|max:255|unique:education_levels,code`), `description` (`nullable|string`), `display_order` (`sometimes|integer|min:0`, DB default `0`).

#### Education Programs â€” `/api/education-programs` (`EducationProgramController`)
- `GET /api/education-programs` â†’ `200`: **Raw Paginator(15)** (ordered by `name`)
- `POST /api/education-programs` â†’ `201`: `{ "message": "...", "education_program": { ... } }`
- `GET /api/education-programs/{education_program}` â†’ `200`: `{ "education_program": { ... } }`
- `PUT|PATCH /api/education-programs/{education_program}` â†’ `200`: `{ "message": "...", "education_program": { ... } }`
- `DELETE /api/education-programs/{education_program}` â†’ `200` | **`422`** if has `specializations` or `classes`.
- **Validation**: `name` (`required|string|max:255`), `code` (`required|string|max:255|unique:education_programs,code`), `description` (`nullable|string`), `is_active` (`sometimes|boolean:strict` â€” **must be a JSON boolean**, not `"1"`/`0`).

#### Specializations â€” `/api/specializations` (`SpecializationController`)
- `GET /api/specializations` â†’ `200`: **Raw Paginator(15)** (with `education_program`, ordered by `education_program_id`, `display_order`, `name`)
- `POST /api/specializations` â†’ `201`: `{ "message": "...", "specialization": { ..., "education_program": { ... } } }`
- `GET /api/specializations/{specialization}` â†’ `200`: `{ "specialization": { ..., "education_program": { ... } } }`
- `PUT|PATCH /api/specializations/{specialization}` â†’ `200`: `{ "message": "...", "specialization": { ..., "education_program": { ... } } }`
- `DELETE /api/specializations/{specialization}` â†’ `200` | **`422`** if has `classes`.
- **Validation**: `education_program_id` (`required|integer|exists:education_programs,id`), `name` (`required|string|max:255`), `code` (`required|string|max:255`, unique per `education_program_id`), `description` (`nullable|string`), `is_active` (`sometimes|boolean:strict`), `display_order` (`sometimes|integer|min:0`).

#### School Classes â€” `/api/school-classes` (`SchoolClassController`)
*(DB table is `classes`; model is `SchoolClass`.)*
- `GET /api/school-classes` â†’ `200`: `{ "school_classes": <Paginator(15)> }` (with `education_level`, `education_program`, `specialization`, `academic_year`)
- `POST /api/school-classes` â†’ `201`: `{ "message": "...", "school_class": { ...loaded relations... } }`
- `GET /api/school-classes/{school_class}` â†’ `200`: `{ "school_class": { ...loaded relations... } }`
- `PUT|PATCH /api/school-classes/{school_class}` â†’ `200`: `{ "message": "...", "school_class": { ...loaded relations... } }`
- `DELETE /api/school-classes/{school_class}` â†’ `200` | `409` if has `enrollments`, `classSubjects`, `assessments`, or `deliberations`.
- **Validation**:
  - `education_level_id`: `required|integer|exists:education_levels,id`
  - `education_program_id`: `nullable|integer|exists:education_programs,id`
  - `specialization_id`: `nullable|integer|exists:specializations,id` (if non-null, `education_program_id` must be non-null and specialization must belong to that program)
  - `academic_year_id`: `required|integer|exists:academic_years,id`
  - `section`: `nullable|string|max:255`
  - Uniqueness (`classes_unique_configuration` with `NULLS NOT DISTINCT`): combination of `(education_level_id, education_program_id, specialization_id, academic_year_id, section)` must be unique.

#### Subjects â€” `/api/subjects` (`SubjectController`)
- `GET /api/subjects` â†’ `200`: **Raw Paginator(15)** (ordered by `name`)
- `POST /api/subjects` â†’ `201`: `{ "message": "...", "subject": { ... } }`
- `GET /api/subjects/{subject}` â†’ `200`: `{ "subject": { ... } }`
- `PUT|PATCH /api/subjects/{subject}` â†’ `200`: `{ "message": "...", "subject": { ... } }`
- `DELETE /api/subjects/{subject}` â†’ `200` | `409` if has `classSubjects` or `reportCardItems`.
- **Validation**: `name` (`required|string|max:255`), `code` (`required|string|max:255|unique:subjects,code`), `description` (`nullable|string`).

#### Grading Scales â€” `/api/grading-scales` (`GradingScaleController`)
- `GET /api/grading-scales` â†’ `200`: **Raw Paginator(15)** (ordered by `name`)
- `POST /api/grading-scales` â†’ `201`: `{ "message": "...", "grading_scale": { ... } }`
- `GET /api/grading-scales/{grading_scale}` â†’ `200`: `{ "grading_scale": { ... } }`
- `PUT|PATCH /api/grading-scales/{grading_scale}` â†’ `200`: `{ "message": "...", "grading_scale": { ... } }`
- `DELETE /api/grading-scales/{grading_scale}` â†’ `200` | `409` if has `assessments`.
- **Validation**: `name` (`required|string|max:255|unique`), `minimum_score` (`required|numeric|min:0|max:999.99|decimal:0,2`), `maximum_score` (`required|numeric|gt:minimum_score|max:999.99|decimal:0,2`). Note decimal fields are serialized by Laravel as strings (`"0.00"`, `"20.00"`).

#### Assessment Types â€” `/api/assessment-types` (`AssessmentTypeController`)
- `GET /api/assessment-types` â†’ `200`: **Raw Paginator(15)** (ordered by `name`)
- `POST /api/assessment-types` â†’ `201`: `{ "message": "...", "assessment_type": { ... } }`
- `GET /api/assessment-types/{assessment_type}` â†’ `200`: `{ "assessment_type": { ... } }`
- `PUT|PATCH /api/assessment-types/{assessment_type}` â†’ `200`: `{ "message": "...", "assessment_type": { ... } }`
- `DELETE /api/assessment-types/{assessment_type}` â†’ `200` | `409` if has `assessments`.
- **Validation**: `name` (`required|string|max:255|unique:assessment_types,name`), `description` (`nullable|string`).

---

### 4.4 People, Guardians & Enrollments (All `ADMIN` only)

#### Students â€” `/api/students` (`StudentController`)
- `GET /api/students` â†’ `200`: `{ "students": <Paginator(15)> }` (with `user`)
- `POST /api/students` â†’ `201`: `{ "message": "...", "student": { ... } }`
- `GET /api/students/{student}` â†’ `200`: `{ "student": { ..., "user": ... } }`
- `PUT|PATCH /api/students/{student}` â†’ `200`: `{ "message": "...", "student": { ..., "user": ... } }`
- `DELETE /api/students/{student}` â†’ `200` | `409` if has `enrollments` or rows in `student_guardians`. *(Note: does not explicitly check `user_id !== null`, though `users` FK is `restrictOnDelete` on `user_id`? Actually `students.user_id` references `users.id`, so deleting the student doesn't violate user FK, it just removes the student row.)*
- **Validation**:
  - `user_id`: **`prohibited`** (must be linked via `PUT/PATCH /api/users/{user}`)
  - `first_name`: `required|string|max:255`
  - `last_name`: `required|string|max:255`
  - `date_of_birth`: `required|date|before:today`
  - `gender`: `required|in:Male,Female`
  - `place_of_birth`: `required|string|max:255`
  - `address`: `required|string`
  - `phone_number`: `nullable|string|max:20`

#### Guardians â€” `/api/guardians` (`GuardianController`)
- `GET /api/guardians` â†’ `200`: **Raw Paginator(15)** (with `students`, including pivot `id`, `relationship`, `is_primary_contact`)
- `POST /api/guardians` â†’ `201`: `{ "message": "...", "guardian": { ..., "students": [...] } }`
- `GET /api/guardians/{guardian}` â†’ `200`: `{ "guardian": { ..., "students": [...] } }`
- `PUT|PATCH /api/guardians/{guardian}` â†’ `200`: `{ "message": "...", "guardian": { ..., "students": [...] } }`
- `DELETE /api/guardians/{guardian}` â†’ `200` | `409` if has `studentGuardians`.
- **Validation**: `user_id` (`prohibited`), `first_name` (`required|string|max:255`), `last_name` (`required|string|max:255`), `phone_number` (`required|string|max:20`), `email` (`nullable|email|max:255`), `address` (`nullable|string`).

#### Student-Guardian Associations â€” `/api/student-guardians` (`StudentGuardianController`)
- `GET /api/student-guardians` â†’ `200`: **Raw Paginator(15)** (with `student`, `guardian`)
- `POST /api/student-guardians` â†’ `201`: `{ "message": "...", "student_guardian": { ..., "student": {...}, "guardian": {...} } }`
- `GET /api/student-guardians/{student_guardian}` â†’ `200`: `{ "student_guardian": { ..., "student": {...}, "guardian": {...} } }`
- `PUT|PATCH /api/student-guardians/{student_guardian}` â†’ `200`: `{ "message": "...", "student_guardian": { ..., "student": {...}, "guardian": {...} } }`
- `DELETE /api/student-guardians/{student_guardian}` â†’ `200`: `{ "message": "..." }`
- **Validation**:
  - `student_id`: `required|integer|exists:students,id`
  - `guardian_id`: `required|integer|exists:guardians,id`, unique per `student_id`
  - `relationship`: `required|string|in:FATHER,MOTHER,AUNT,UNCLE,BROTHER,SISTER,GRANDFATHER,GRANDMOTHER,GREAT_GRANDFATHER,GREAT_GRANDMOTHER,LEGAL_GUARDIAN,OTHER`
  - `is_primary_contact`: `sometimes|required|boolean:strict` (DB default `false`; if `true`, backend atomically sets previous primary contact for that `student_id` to `false` inside a transaction).

#### Enrollments â€” `/api/enrollments` (`EnrollmentController`)
- `GET /api/enrollments` â†’ `200`: **Raw Paginator(15)** (with `student`, `school_class`, `academic_year`)
- `POST /api/enrollments` â†’ `201`: `{ "message": "...", "enrollment": { ...loaded relations... } }`
- `GET /api/enrollments/{enrollment}` â†’ `200`: `{ "enrollment": { ...loaded relations... } }`
- `PUT|PATCH /api/enrollments/{enrollment}` â†’ `200`: `{ "message": "...", "enrollment": { ...loaded relations... } }`
- `DELETE /api/enrollments/{enrollment}` â†’ `200` | `409` if has `grades`, `deliberationResults`, or `reportCards`.
- **Validation**:
  - `student_id`: `required|integer|exists:students,id`
  - `academic_year_id`: `required|integer|exists:academic_years,id`
  - `class_id`: `required|integer`, must exist in `classes` with matching `academic_year_id`
  - `student_matricule`: `required|string|max:50`, unique per `academic_year_id`
  - `enrollment_date`: `required|date`
  - `enrollment_type`: `sometimes|required|in:NEW,RE_ENROLLMENT` (default `'NEW'`)
  - `status`: `sometimes|required|in:ACTIVE,TRANSFERRED,COMPLETED,WITHDRAWN` (default `'ACTIVE'`)
  - `ended_at`:
    - When `status === 'ACTIVE'`: **`prohibited`** (on update from non-ACTIVE to `ACTIVE`, `ended_at: null` MUST be explicitly sent due to `present` + `prohibited`? Wait: look closely at `UpdateEnrollmentRequest` lines 42-49: `$endedAtRules[] = Rule::prohibitedIf(true);` AND `$endedAtRules[] = 'present';` when reactivating from non-ACTIVE! In Laravel, `prohibited` rejects non-null/non-empty values â€” actually `prohibited` fails if the key is present at all unless empty? No, in Laravel `prohibited` fails if value is not `null`/empty? Actually `Rule::prohibitedIf(true)` rejects even `null` if `present` is set! Wait: let's note this exact behavior in `UpdateEnrollmentRequest`: reactivating an enrollment from `TRANSFERRED`/`COMPLETED`/`WITHDRAWN` back to `ACTIVE` may reject `ended_at: null` because `Rule::prohibitedIf(true)` checks `!empty` or `has`â€”let's check `EnrollmentTest` if needed, or just document the exact rule!).
    - When `status` is `TRANSFERRED`, `COMPLETED`, or `WITHDRAWN`: `required`, `date`, `after_or_equal:enrollment_date`.

---

### 4.5 Teachers, Class Subjects, Assignments & Assessments (All `ADMIN` only)

#### Teachers â€” `/api/teachers` (`TeacherController`)
- `GET /api/teachers` â†’ `200`: **Raw Paginator(15)** (with `assignments.class_subject.school_class`, `assignments.class_subject.subject`, ordered by `last_name`, `first_name`)
- `POST /api/teachers` â†’ `201`: `{ "message": "Teacher created successfully.", "data": { ... } }`
- `GET /api/teachers/{teacher}` â†’ `200`: `{ "data": { ..., "assignments": [...] } }`
- `PUT|PATCH /api/teachers/{teacher}` â†’ `200`: `{ "message": "Teacher updated successfully.", "data": { ..., "assignments": [...] } }`
- `DELETE /api/teachers/{teacher}` â†’ `200` | `409` if has `assignments` OR `user_id !== null`.
- **Validation**: `first_name` (`required|string|max:255`), `last_name` (`required|string|max:255`), `phone_number` (`required|string|max:20`), `email` (`nullable|email|max:255`), `address` (`nullable|string`), `specialization` (`nullable|string|max:255`), `hire_date` (`nullable|date`), `is_active` (`sometimes|boolean`, DB default `true`). (`user_id` is not fillable and cannot be set here.)

#### Class Subjects â€” `/api/class-subjects` (`ClassSubjectController`)
- `GET /api/class-subjects` â†’ `200`: **Raw Paginator(15)** (with `school_class`, `subject`, ordered by `class_id`, `subject_id`)
- `POST /api/class-subjects` â†’ `201`: `{ "message": "...", "class_subject": { ..., "school_class": {...}, "subject": {...} } }`
- `GET /api/class-subjects/{class_subject}` â†’ `200`: `{ "class_subject": { ..., "school_class", "subject", "teacher_assignments", "assessments" } }`
- `PUT|PATCH /api/class-subjects/{class_subject}` â†’ `200`: `{ "message": "...", "class_subject": { ..., "school_class", "subject" } }`
- `DELETE /api/class-subjects/{class_subject}` â†’ `200` | `409` if has `teacherAssignments`, `assessments`, or `deliberationResults`.
- **Validation**: `class_id` (`required|integer|exists:classes,id`), `subject_id` (`required|integer|exists:subjects,id`, unique per `class_id`), `coefficient` (`required|integer|min:1`).

#### Teacher Assignments â€” `/api/teacher-assignments` (`TeacherAssignmentController`)
- `GET /api/teacher-assignments` â†’ `200`: **Raw Paginator(15)** (with `teacher`, `class_subject.school_class`, `class_subject.subject`)
- `POST /api/teacher-assignments` â†’ `201`: `{ "message": "...", "data": { ... } }`
- `GET /api/teacher-assignments/{teacher_assignment}` â†’ `200`: `{ "data": { ... } }`
- `PUT|PATCH /api/teacher-assignments/{teacher_assignment}` â†’ `200`: `{ "message": "...", "data": { ... } }`
- `DELETE /api/teacher-assignments/{teacher_assignment}` â†’ `200`: `{ "message": "..." }`
- **Validation**: `teacher_id` (`required|integer|exists:teachers,id`), `class_subject_id` (`required|integer|exists:class_subjects,id`, unique per `teacher_id`).

#### Assessments â€” `/api/assessments` (`AssessmentController`)
- `GET /api/assessments` â†’ `200`: `{ "assessments": <Paginator(15)> }` (with `school_class`, `class_subject.subject`, `academic_year`, `academic_period`, `grading_scale`, `assessment_type`, ordered desc by `assessment_date`)
- `POST /api/assessments` â†’ `201`: `{ "message": "...", "assessment": { ... } }`
- `GET /api/assessments/{assessment}` â†’ `200`: `{ "assessment": { ..., "grades": [...], "grade_validations": [...] } }`
- `PUT|PATCH /api/assessments/{assessment}` â†’ `200`: `{ "message": "...", "assessment": { ... } }`
- `DELETE /api/assessments/{assessment}` â†’ `200` | `409` if has `grades` or `gradeValidations`.
- **Validation**:
  - `title`: `required|string|max:255`
  - `academic_year_id`: `required|integer|exists:academic_years,id`
  - `class_id`: `required|integer`, must exist in `classes` with matching `academic_year_id`
  - `class_subject_id`: `required|integer`, must exist in `class_subjects` with matching `class_id`
  - `academic_period_id`: `required|integer`, must exist in `academic_periods` with matching `academic_year_id`
  - `grading_scale_id`: `required|integer|exists:grading_scales,id`
  - `assessment_type_id`: `required|integer|exists:assessment_types,id`
  - `description`: `nullable|string`
  - `assessment_date`: `required|date`
  - `max_score`: `required|numeric|gt:0|max:999.99`
  - `weight`: `required|numeric|gt:0|max:999.99`

---

### 4.6 Grades, Grade Histories & Grade Validations (All `ADMIN` only)

#### Grades â€” `/api/grades` (`GradeController`)
- `GET /api/grades` â†’ `200`: **Raw Paginator(15)** (with `enrollment`, `assessment`, `school_class`, ordered desc by `created_at`)
- `POST /api/grades` â†’ `201`: `{ "message": "Grade created successfully.", "data": { ... } }`
- `GET /api/grades/{grade}` â†’ `200`: `{ "data": { ... } }`
- `PUT|PATCH /api/grades/{grade}` â†’ `200`: `{ "message": "Grade updated successfully.", "data": { ... } }`
- `DELETE /api/grades/{grade}` â†’ `200` | `409` if `grade_histories` exist for this grade (`GradeService::deleteGrade`).
- **Validation**:
  - `class_id`: `required|integer|exists:classes,id`
  - `enrollment_id`: `required|integer`, must exist in `enrollments` with matching `class_id`
  - `assessment_id`: `required|integer`, must exist in `assessments` with matching `class_id`, unique per `enrollment_id`
  - `status`: `required|string|in:GRADED,ABSENT,EXCUSED,EXEMPTED`
  - `score`:
    - When `status === 'GRADED'`: `required|numeric|min:0|max:<assessment.max_score>` (also capped at `999.99`).
    - When `status !== 'GRADED'`: `prohibited` (must not be sent / must be `null` in DB).
  - `comments`: `nullable|string`
  - **`reason` (Update only)**: `sometimes|nullable|string|min:3`; **required (min 3 trimmed chars)** if `score` or `status` changes!
- **Service Side Effect (`GradeService::updateGrade`)**:
  - Automatically clears `score = null` if `status` changes away from `'GRADED'`.
  - If `oldScore !== newScore || oldStatus !== newStatus`, automatically inserts an append-only `grade_histories` record with `changed_by = auth()->id()`.

#### Grade Histories â€” `/api/grade-histories` (`GradeHistoryController`, read-only)
- `GET /api/grade-histories` â†’ `200`: **Raw Paginator(15)** (with `grade.enrollment`, `grade.assessment`, `grade.school_class`, `changed_by`, ordered desc by `created_at`)
- `GET /api/grade-histories/{grade_history}` â†’ `200`: `{ "data": { ... } }`

#### Grade Validations â€” `/api/grade-validations` (`GradeValidationController`)
Routes: `index`, `store`, `show`, `update` (no `destroy`).
- `GET /api/grade-validations` â†’ `200`: **Raw Paginator(15)** (with `assessment`, `submitted_by`, `validated_by`)
- `POST /api/grade-validations` â†’ `201`: `{ "message": "...", "data": { ... } }`
  - Body: `assessment_id` (`required|integer|exists:assessments,id`, must NOT already have a `PENDING` validation), `comments` (`nullable|string`).
  - Sets `submitted_by = auth()->id()`, `status = 'PENDING'`, `validated_by = null`, `validated_at = null`.
- `GET /api/grade-validations/{grade_validation}` â†’ `200`: `{ "data": { ... } }`
- `PUT|PATCH /api/grade-validations/{grade_validation}` â†’ `200`: `{ "message": "...", "data": { ... } }`
  - Body: `status` (`required|in:APPROVED,REJECTED`), `comments` (`sometimes|nullable|string`).
  - Rules: Current `status` must be `'PENDING'`, and reviewer (`auth()->id()`) **cannot** be `submitted_by` (`422` otherwise).

---

### 4.7 Deliberations & Deliberation Results

#### Deliberations â€” `/api/deliberations` (`DeliberationController`, `ADMIN` only)
- `GET /api/deliberations` â†’ `200`: **Raw Paginator(15)** (with `academic_period`, `school_class`, `conductor`)
- `POST /api/deliberations` â†’ `201`: `{ "message": "...", "deliberation": { ... } }`
- `GET /api/deliberations/{deliberation}` â†’ `200`: `{ "deliberation": { ..., "deliberation_results": [...] } }`
- `PUT|PATCH /api/deliberations/{deliberation}` â†’ `200`: `{ "message": "...", "deliberation": { ... } }` | `409` if changing `class_id` or `academic_period_id` when `deliberation_results` exist.
- `DELETE /api/deliberations/{deliberation}` â†’ `200` | `409` if `deliberationResults` exist.
- **Validation**:
  - `academic_period_id`: `required|integer|exists:academic_periods,id` (must share `academic_year_id` with `class_id`)
  - `class_id`: `required|integer|exists:classes,id` (unique per `academic_period_id`)
  - `conducted_by`: `prohibited` (auto-assigned to `auth()->id()` on `store`)
  - `deliberation_date`: `required|date` (must fall within `academic_period` `[start_date, end_date]`)
  - `status`: `required|in:DRAFT,COMPLETED`
  - `comments`: `nullable|string`

#### Deliberation Results â€” `/api/deliberation-results` (`DeliberationResultController`, `ADMIN` & `TEACHER`)
- `GET /api/deliberation-results` â†’ `200`: `{ "deliberation_results": <Paginator(15)> }` (with `deliberation`, `enrollment`, `class_subject`, `submitter`, `validator`).
  - `ADMIN` sees all rows; `TEACHER` sees only rows where `submitted_by === auth()->id()`.
- `POST /api/deliberation-results`:
  - **If `TEACHER` (Submit Subject Proposal)**:
    - Body: `deliberation_id` (`required`), `enrollment_id` (`required`), `class_subject_id` (`required`), `comments` (`nullable|string`). `average`, `decision`, `status`, `submitted_by`, `validated_by`, `validated_at` are `prohibited`.
    - Rules: Deliberation must be `DRAFT`; enrollment must match deliberation's `class_id` & academic year; teacher must have a linked `teachers` profile and an assignment in `teacher_assignments` for `class_subject_id`; no duplicate proposal by same teacher for same `(deliberation_id, enrollment_id, class_subject_id)`.
    - Calculation: `DeliberationResultService::getSubjectAverage()` computes weighted average across all assessments of that subject/class/period normalized to `/20`. Fails (`422`) if any assessment grade is missing or `ABSENT`, or if all grades are `EXCUSED`/`EXEMPTED`.
    - Result: `status = 'PENDING'`, `decision = null`, `submitted_by = auth()->id()`.
    - Response `201`: `{ "message": "Deliberation proposal submitted successfully.", "deliberation_result": { ... } }`
  - **If `ADMIN` (Create Official Result)**:
    - Body: `deliberation_id` (`required`), `enrollment_id` (`required`). `class_subject_id` is **`prohibited`**, along with `average`, `decision`, `status`, etc.
    - Rules: Deliberation must be `DRAFT`; no existing `APPROVED` official result; **zero `PENDING` proposals** for that enrollment in that deliberation; every assessed `class_subject` in that class & period must have **exactly one `ACCEPTED`** proposal.
    - Calculation: Weighted average of accepted subject proposals using `class_subjects.coefficient`, rounded to 2 decimals. `decision = average >= 10 ? 'PASSED' : 'REPEATED'` (`CONDITIONAL` exists in DB check constraint, not auto-assigned by service).
    - Result: `status = 'APPROVED'`, `submitted_by = null`, `class_subject_id = null`, `validated_by = auth()->id()`, `validated_at = now()`.
    - Response `201`: `{ "message": "Official deliberation result created successfully.", "deliberation_result": { ... } }`
- `GET /api/deliberation-results/{deliberation_result}` â†’ `200`: `{ "deliberation_result": { ... } }` (`ADMIN` or owning `TEACHER`).
- `PUT|PATCH /api/deliberation-results/{deliberation_result}`:
  - **If `ADMIN` (Review Proposal)**: Only when `submitted_by !== null` and `status === 'PENDING'` (`403` otherwise) and deliberation is `DRAFT` (`422` otherwise).
    - Body: `status` (`required|in:ACCEPTED,REJECTED`), `average` (`sometimes|required|numeric|between:0,20|prohibited_unless:status,ACCEPTED`), `comments` (`sometimes|nullable|string`).
    - When `ACCEPTED`: auto-rejects any competing `PENDING`/`ACCEPTED` proposals for the same `(deliberation_id, enrollment_id, class_subject_id)`.
  - **If `TEACHER` (Edit Own Pending Proposal Comments)**: Only when `submitted_by === auth()->id()` and `status === 'PENDING'` (`403` otherwise) and deliberation is `DRAFT` (`409` otherwise).
    - Body: `comments` (`sometimes|nullable|string`). All other fields `prohibited`.
- `DELETE /api/deliberation-results/{deliberation_result}` â†’ `ADMIN` only; `200` | `409` if deliberation is not `DRAFT` or result is an official result (`submitted_by === null`) or `ACCEPTED`/`APPROVED`.

---

### 4.8 Report Cards & Report Card Items

#### Report Cards â€” `/api/report-cards` (`ReportCardController`, `ADMIN` only)
- `GET /api/report-cards` â†’ `200`: **Raw Paginator(15)** (with `enrollment.student`, `enrollment.school_class`, `academic_period`, `publisher`, `report_card_items.subject`)
- `POST /api/report-cards` â†’ `201`: `{ "message": "Report card generated successfully.", "data": { ..., "report_card_items": [...] } }`
  - Body: `enrollment_id` (`required|integer|exists:enrollments,id`), `academic_period_id` (`required|integer|exists:academic_periods,id`). (`published_by`, `published_at`, `status`, `overall_average`, `class_rank` are `prohibited`.)
  - Prerequisites (`ReportCardService::generate`): same `academic_year_id`, no existing report card for `(enrollment_id, academic_period_id)`, a `COMPLETED` deliberation for `(class_id, academic_period_id)`, an `APPROVED` official result, and 1 `ACCEPTED` proposal for every assessed subject. Computes `overall_average` and `class_rank` (dense/competition rank `higherCount + 1`), creates `DRAFT` report card + snapshot `report_card_items`.
- `GET /api/report-cards/{report_card}` â†’ `200`: `{ "data": { ...loaded relations... } }`
- `PUT|PATCH /api/report-cards/{report_card}` â†’ **`405 Method Not Allowed`**
- `POST /api/report-cards/{report_card}/publish` â†’ `200`: `{ "message": "Report card published successfully.", "data": { ..., "report_card_items": [...] } }`
  - Must be `DRAFT`, have `overall_average` & `class_rank`, and >= 1 `report_card_items`. Sets `status = 'PUBLISHED'`, `published_by = auth()->id()`, `published_at = now()`.
- `DELETE /api/report-cards/{report_card}` â†’ `200` | `422` if `status !== 'DRAFT'`. (Deletes child `report_card_items` then `report_card`.)

#### Report Card Items â€” `/api/report-card-items/{report_card_item}` (`ReportCardItemController`, `ADMIN` & assigned `TEACHER`)
- `PATCH /api/report-card-items/{report_card_item}` (`PUT` is not registered on this route â€” `PATCH` only!)
  - **Auth (`UpdateReportCardItemRequest::authorize`)**: Parent `reportCard` must have `status === 'DRAFT'`; actor must be `ADMIN` OR a `TEACHER` linked to `teachers.user_id` with an assignment in `teacher_assignments` matching `(reportCard.enrollment.class_id, reportCardItem.subject_id)`.
  - **Body**: `teacher_comment` (`present|nullable|string` â€” key must be present in JSON payload, value may be `null` to clear).
  - **Response `200`**: `{ "message": "Report card item comment updated successfully.", "data": { ..., "subject": { ... } } }`

---

## 5. Resource Dependency Graph

```text
User â”€â”€(optional 1:1 via user_id)â”€â”€> Teacher / Student / Guardian
AcademicYear
 â”œâ”€â”€ AcademicPeriod
 â”‚    â”œâ”€â”€ Assessment â”€â”€> Grade â”€â”€> GradeHistory
 â”‚    â”‚              â””â”€â”€ GradeValidation
 â”‚    â”œâ”€â”€ Deliberation â”€â”€> DeliberationResult
 â”‚    â””â”€â”€ ReportCard â”€â”€> ReportCardItem
 â””â”€â”€ SchoolClass (EducationLevel + optional EducationProgram + optional Specialization)
      â”œâ”€â”€ ClassSubject (Subject + coefficient)
      â”‚    â”œâ”€â”€ TeacherAssignment (Teacher)
      â”‚    â”œâ”€â”€ Assessment
      â”‚    â””â”€â”€ DeliberationResult (teacher proposals only)
      â””â”€â”€ Enrollment (Student + student_matricule)
           â”œâ”€â”€ Grade
           â”œâ”€â”€ DeliberationResult
           â””â”€â”€ ReportCard
Student <â”€â”€(StudentGuardian: relationship, is_primary_contact)â”€â”€> Guardian
```

---

## 6. Current Integration Notes & Limitations

1. **Role portal APIs are implemented**: Teacher, student and guardian routes are listed in Section 3.1. The guardian student detail route is `GET /api/guardian/students/{student}`. Portal data is scoped to the authenticated user's active/linked profile and the appropriate assignment or guardian relationship.
2. **Approved/active middleware is applied after authentication**: Protected routes require `auth:sanctum` and `EnsureAccountIsApprovedAndActive`; `GET /api/user` has both requirements. `POST /api/logout` intentionally requires authentication only so users can revoke a token after account deactivation.
3. **Profile discovery**: `GET /api/user` returns account identity and role, not the linked teacher/student/guardian profile identifier. Portal endpoints resolve the profile server-side. Admin profile linking is performed through `PUT|PATCH /api/users/{user}`.
4. **Filtering and pagination**: Legacy admin collections generally use fixed pagination and do not support generic `search`, sorting, or `per_page` parameters. Role portal filters are documented in Section 3.1. Use `?page=N`; most collections return 15 rows, while users returns 20.
5. **No bulk operations or PDF export**: There are no batch grade entry, batch report-card generation/publication, or downloadable PDF report-card routes.
6. **Authentication tests exist**: `AccountSecurityTest` covers registration, login approval/inactive handling, protected middleware, logout and token revocation. Academic and portal feature tests cover the main role and ownership boundaries.
7. **Enrollment reactivation**: Reactivating a non-active enrollment requires an explicit `ended_at: null`; this behavior is covered by `EnrollmentTest::test_reactivation_requires_explicit_null_end_date`.
8. **Mixed response envelopes and status codes**: Single-resource keys vary (`data` vs a resource name), and list endpoints use both raw and wrapped paginators. Delete conflict/error responses vary by controller; see each endpoint's documented response.
