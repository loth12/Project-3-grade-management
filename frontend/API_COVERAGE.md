# SGMS Frontend API Coverage

This inventory is based on the current backend routes and the request/controller/resource behavior in `backend/`. The frontend sends the existing contract; it does not treat a successful local action as a server result. See [`docs/FRONTEND_API_INTEGRATION.md`](../docs/FRONTEND_API_INTEGRATION.md) for complete per-resource fields, validation rules, envelopes, and pagination details.

All listed protected endpoints require a Sanctum Bearer token and an approved, active account. Role restrictions and ownership checks are enforced by the API; frontend route guards are only a navigation aid. Unless noted otherwise, collection screens use the backend paginator and detail screens display the returned resource.

## Authentication and account routes

| Method and URL | Access | Request / response | Frontend page and action |
|---|---|---|---|
| `POST /api/register` | Public | `name`, `email`, `password`, `password_confirmation`; returns pending user, no role/profile | Register: create ordinary pending account |
| `POST /api/login` | Public | `email`, `password`; returns bearer token and user or 401/403 account status | Login: persist token and route by API role |
| `POST /api/logout` | Any authenticated user, including inactive/unapproved | Revokes current token | Sidebar sign out |
| `GET /api/user` | Any approved, active role | Current identity; no linked profile ID | Session bootstrap and role guards |
| `GET /api/users` | ADMIN | Raw paginator, 20/page | User Accounts list |
| `GET /api/users/{user}` | ADMIN or account owner | `{user: ...}` | Account identity/details |
| `PUT/PATCH /api/users/{user}` | ADMIN or account owner | Common name/email/password; ADMIN account status, role, active flag, and profile ID; `{message,user}` | User Accounts: approve/reject, assign role/profile, activate/deactivate; Account Settings: self-edit |

No user-create endpoint exists. Users register publicly; administrators approve and link an existing profile. Profile IDs are selected from complete paginated profile lists. An ADMIN role has no profile ID.

## ADMIN resource workspace

Each resource below is represented by `/admin/{resource}` using the shared paginated table, detail modal, and API-backed create/update/delete form where those HTTP methods exist. All these routes are ADMIN-only. Create/update bodies use the fields and constraints in the integration reference; list endpoints generally accept only `page` (local search applies to the current page). Single resources use their documented snake_case key or `data`; collection paginators may be wrapped or raw.

| API resource / methods | Request and frontend actions |
|---|---|
| `/api/academic-years` GET/POST/GET id/PUT-PATCH/DELETE | Name, date range, active; manage school years |
| `/api/academic-periods` GET/POST/GET id/PUT-PATCH/DELETE | Academic year ID, name, date range; manage year periods |
| `/api/education-levels` GET/POST/GET id/PUT-PATCH/DELETE | Name, code, description, display order |
| `/api/education-programs` GET/POST/GET id/PUT-PATCH/DELETE | Name, code, description, active flag |
| `/api/specializations` GET/POST/GET id/PUT-PATCH/DELETE | Education program, name, code, description, active, display order |
| `/api/school-classes` GET/POST/GET id/PUT-PATCH/DELETE | Education level/program/specialization, year, section |
| `/api/subjects` GET/POST/GET id/PUT-PATCH/DELETE | Name, code, description |
| `/api/grading-scales` GET/POST/GET id/PUT-PATCH/DELETE | Name, minimum and maximum score |
| `/api/assessment-types` GET/POST/GET id/PUT-PATCH/DELETE | Name and description |
| `/api/students` GET/POST/GET id/PUT-PATCH/DELETE | Student identity and contact fields; `user_id` is prohibited. Link through User Accounts. |
| `/api/guardians` GET/POST/GET id/PUT-PATCH/DELETE | Guardian identity/contact fields; `user_id` is prohibited. |
| `/api/student-guardians` GET/POST/GET id/PUT-PATCH/DELETE | Student, guardian, relationship, primary-contact flag |
| `/api/enrollments` GET/POST/GET id/PUT-PATCH/DELETE | Student, class/year, matricule, date, type, status, end date; supports validated reactivation |
| `/api/teachers` GET/POST/GET id/PUT-PATCH/DELETE | Teacher identity/contact/specialization/hire date/active flag; `user_id` is managed through User Accounts |
| `/api/class-subjects` GET/POST/GET id/PUT-PATCH/DELETE | Class, subject, coefficient |
| `/api/teacher-assignments` GET/POST/GET id/PUT-PATCH/DELETE | Teacher and class-subject association |
| `/api/assessments` GET/POST/GET id/PUT-PATCH/DELETE | Title, year/class/class-subject/period, scale/type, date, maximum score, weight |
| `/api/grades` GET/POST/GET id/PUT-PATCH/DELETE | Class, enrollment, assessment, status, score; score/status changes require a reason and create history; ownership is immutable on update |
| `/api/grade-histories` GET/GET id | Read-only grade audit history |
| `/api/grade-validations` GET/POST/GET id/PUT-PATCH | Submit validation by assessment; review pending submission as APPROVED or REJECTED with optional comments; no delete endpoint |
| `/api/deliberations` GET/POST/GET id/PUT-PATCH/DELETE | Create DRAFT and manage deliberation; COMPLETED transition checks proposal/result prerequisites |
| `/api/deliberation-results` GET/POST/GET id/PUT-PATCH/DELETE | Create official results, inspect proposals, accept/reject pending teacher proposals; API applies official-result and proposal rules |
| `/api/report-cards` GET/POST/GET id/DELETE | Generate from enrollment + academic period, inspect, delete DRAFT; `POST /api/report-cards/{id}/publish` publishes. Ordinary PUT/PATCH is intentionally unavailable. |
| `PATCH /api/report-card-items/{id}` | Update `teacher_comment` only on DRAFT cards; ADMIN may edit all items, assigned TEACHER only assigned-subject items |

Foreign-key form inputs query every page of the related API resource so a valid record is not hidden after page one. Destructive actions still rely on API dependency/state checks and show API conflict/validation messages.

## TEACHER portal

All routes below require TEACHER plus a linked active teacher profile. Queries are scoped to active assignments; displayed filters narrow those scoped results.

| Method and URL | Request / response | Frontend screen and actions |
|---|---|---|
| `GET /api/teacher/assignments` | Filters `academic_year_id`, `class_id`; raw paginator | Assignments |
| `GET /api/teacher/enrollments`, `GET .../{enrollment}` | Filters `class_id`, `academic_year_id`, `status`; paginator and `{data}` detail | Enrollments and detail |
| `GET /api/teacher/assessments`, `GET .../{assessment}` | Filters `class_id`, `class_subject_id`, `academic_period_id` | Assessments and detail |
| `GET/POST /api/teacher/grades`, `GET/PUT/PATCH/DELETE .../{grade}` | Create uses class/enrollment/assessment/status/score; update score/status requires reason; history preserved | Grades, create/edit/delete/detail |
| `GET /api/teacher/grade-histories`, `GET .../{grade_history}` | Read-only, assignment-scoped history | Grade history and detail |
| `GET/POST /api/teacher/grade-validations`, `GET .../{grade_validation}` | Submit `assessment_id` and optional comments; only ADMIN reviews | Grade validations and detail |
| `GET /api/teacher/deliberations`, `GET .../{deliberation}` | Assigned classes only | Deliberations and detail |
| `GET /api/teacher/report-cards`, `GET .../{report_card}` | Assigned classes; card items filtered to assigned subjects; DRAFT and PUBLISHED are visible | Report cards; DRAFT assigned-subject comments can be updated |
| `GET/POST /api/deliberation-results`, `GET/PATCH .../{deliberation_result}` | Submit proposal with deliberation, enrollment, class-subject, comments; update own pending proposal comments only | Deliberation proposals and details |
| `PATCH /api/report-card-items/{id}` | `teacher_comment`; only own assigned subject on a DRAFT card | Report-card item editor in card detail |

Teacher proposal deletion/review is not exposed as a teacher action. Teachers cannot approve their own proposal, review grade validations, modify published report cards, or access unassigned records.

## STUDENT portal

All routes require STUDENT and a linked student profile; no student ID is submitted as ownership proof. All data is scoped to the authenticated profile.

| Method and URL | Request / response | Frontend screen and actions |
|---|---|---|
| `GET /api/student/profile` | Own linked profile | Profile |
| `GET /api/student/enrollments`, `GET .../{enrollment}` | Optional `academic_year_id`; paginator and `{data}` | Enrollments and detail |
| `GET /api/student/grades`, `GET .../{grade}` | Optional `academic_period_id`, `enrollment_id` | Grades and detail |
| `GET /api/student/deliberation-results` | Official approved/validated results only, from COMPLETED deliberations | Official results |
| `GET /api/student/report-cards`, `GET .../{report_card}` | Own PUBLISHED cards only | Published report cards and read-only details |

## GUARDIAN portal

All routes require GUARDIAN and a linked guardian profile. Each student and nested request is checked against `student_guardians` by the API.

| Method and URL | Request / response | Frontend screen and actions |
|---|---|---|
| `GET /api/guardian/students` | Linked students, paginator | My Students |
| `GET /api/guardian/students/{student}` | Linked student detail | Student overview |
| `GET /api/guardian/students/{student}/enrollments` | Student-scoped paginator | Student enrollments |
| `GET /api/guardian/students/{student}/grades` | Optional `academic_period_id`, `enrollment_id` | Student grades |
| `GET /api/guardian/students/{student}/deliberation-results` | Official results from COMPLETED deliberations only | Official results |
| `GET /api/guardian/students/{student}/report-cards` | PUBLISHED cards only | Published cards |
| `GET /api/guardian/students/{student}/report-cards/{report_card}` | Linked student's PUBLISHED card detail | Read-only report card detail |

## Known backend limits shown honestly in the UI

- No public ADMIN registration, password-reset, user-create, or profile-linking endpoint exists. Ordinary registration and ADMIN-managed approval/profile linking are used.
- No activity-feed, aggregate performance analytics, search/sort, or configurable page-size endpoint exists. Dashboard counts are fetched from real first-page paginator metadata; there is no fabricated activity/performance chart.
- There is no student/guardian report-card export/download endpoint, so the frontend displays API data and does not simulate a PDF export.
- Grade-validation, deliberation, and publication actions are limited to the operations exposed by the current routes. API validation errors remain visible to the user.
