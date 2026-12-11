# Frontend Implementation Plan

> **Stack**: React.js, TypeScript, Vite, Tailwind CSS, React Router, TanStack Query, Axios
> **UI Language**: English
> **Constraint**: Build against the implemented Laravel API in `backend/` (see [FRONTEND_API_INTEGRATION.md](./FRONTEND_API_INTEGRATION.md)). Do not assume endpoints or permissions beyond that reference.

---

## 1. Recommended React Architecture

A feature-sliced, layered architecture inside `frontend/src/` keeps API normalization, TypeScript domain types, TanStack Query hooks, and role-based pages cleanly separated:

```text
frontend/
â”œâ”€â”€ index.html
â”œâ”€â”€ package.json
â”œâ”€â”€ tsconfig.json
â”œâ”€â”€ vite.config.ts
â””â”€â”€ src/
    â”œâ”€â”€ main.tsx
    â”œâ”€â”€ App.tsx
    â”œâ”€â”€ index.css                      # Tailwind CSS entry & design tokens
    â”œâ”€â”€ api/
    â”‚   â”œâ”€â”€ axiosClient.ts             # Axios instance, Bearer token & 401/403/422 handling
    â”‚   â”œâ”€â”€ normalizers.ts             # Helpers for raw vs wrapped paginators & single-item envelopes
    â”‚   â””â”€â”€ endpoints/                 # Typed API modules mirroring backend routes
    â”‚       â”œâ”€â”€ auth.api.ts
    â”‚       â”œâ”€â”€ users.api.ts
    â”‚       â”œâ”€â”€ academicStructure.api.ts
    â”‚       â”œâ”€â”€ people.api.ts          # students, guardians, student-guardians, enrollments
    â”‚       â”œâ”€â”€ teaching.api.ts        # teachers, class-subjects, teacher-assignments
    â”‚       â”œâ”€â”€ grading.api.ts         # assessments, grades, grade-histories, grade-validations
    â”‚       â”œâ”€â”€ deliberations.api.ts   # deliberations, deliberation-results
    â”‚       â””â”€â”€ reportCards.api.ts     # report-cards, report-card-items
    â”œâ”€â”€ types/
    â”‚   â”œâ”€â”€ auth.types.ts
    â”‚   â”œâ”€â”€ pagination.types.ts
    â”‚   â”œâ”€â”€ academic.types.ts
    â”‚   â”œâ”€â”€ people.types.ts
    â”‚   â”œâ”€â”€ grading.types.ts
    â”‚   â”œâ”€â”€ deliberation.types.ts
    â”‚   â””â”€â”€ reportCard.types.ts
    â”œâ”€â”€ hooks/
    â”‚   â”œâ”€â”€ useAuth.ts
    â”‚   â””â”€â”€ queries/                   # TanStack Query hooks + centralized queryKeys.ts
    â”œâ”€â”€ context/
    â”‚   â””â”€â”€ AuthContext.tsx            # Token persistence, /api/user bootstrap, login/logout
    â”œâ”€â”€ router/
    â”‚   â”œâ”€â”€ AppRouter.tsx
    â”‚   â”œâ”€â”€ ProtectedRoute.tsx         # Requires valid session
    â”‚   â”œâ”€â”€ RoleRoute.tsx              # Checks user.role & account_status === 'APPROVED'
    â”‚   â””â”€â”€ PublicOnlyRoute.tsx        # Redirects authenticated users to role home
    â”œâ”€â”€ components/
    â”‚   â”œâ”€â”€ layout/                    # AppShell, Sidebar, Topbar, Breadcrumbs
    â”‚   â”œâ”€â”€ ui/                        # Button, Input, Select, Modal, Badge, Card, Toast, ConfirmDialog
    â”‚   â”œâ”€â”€ data/                      # PaginatedTable, DetailList, EmptyState, ErrorBanner
    â”‚   â””â”€â”€ forms/                     # FormField, ValidationErrorsAlert (handles Laravel 422 bags)
    â”œâ”€â”€ pages/
    â”‚   â”œâ”€â”€ auth/                      # LoginPage, RegisterPage, UnauthorizedPage
    â”‚   â”œâ”€â”€ account/                   # ProfileSettingsPage (all roles via /users/{id})
    â”‚   â”œâ”€â”€ admin/                     # Full academic & evaluation management pages
    â”‚   â”œâ”€â”€ teacher/                   # Teacher dashboard, proposals, report-card comments
    â”‚   â”œâ”€â”€ student/                   # Student academic portal
    â”‚   â””â”€â”€ guardian/                  # Guardian linked-student portal
    â””â”€â”€ utils/
        â”œâ”€â”€ errorParser.ts             # Extracts Laravel 422 field errors & 409/422 messages
        â”œâ”€â”€ formatters.ts              # Dates, scores (/20), status labels
        â””â”€â”€ constants.ts               # Backend enum constants (roles, statuses, relationships)
```

---

## 2. Routing & Protected-Route Strategy

### 2.1 Session Bootstrap
1. Store the Sanctum Bearer token (`sgms_token`) in `localStorage` (or `sessionStorage` if stricter session scope is preferred).
2. On app mount (`AuthContext`), if a token exists, call `GET /api/user` to hydrate `{ id, name, email, role, account_status }`.
3. If `GET /api/user` returns `401`, clear the token and redirect to `/login`.
4. Protected API routes enforce approved and active account status on the server. `GET /api/user` hydrates identity and role; use the role portal endpoints for linked profile data. Clear local credentials after `401`; handle `403` as account or permission denial.

### 2.2 Route Guards
- **`PublicOnlyRoute`**: Wraps `/login` and `/register`. If authenticated, redirects to the user's role home route (`/admin`, `/teacher`, `/student`, or `/guardian`).
- **`ProtectedRoute`**: Requires non-null `user`. Redirects unauthenticated visitors to `/login` (preserving `location.state.from`).
- **`RoleRoute allowedRoles={[...]}`**: Verifies `user.account_status === 'APPROVED'`, `user.role !== null`, and `allowedRoles.includes(user.role)`. Otherwise redirects to `/unauthorized` (403 view).

### 2.3 Route Map
| Path | Access | Page |
|---|---|---|
| `/login` | Public | `LoginPage` (displays specific feedback for `401`, `403 PENDING/REJECTED`, `403 deactivated`) |
| `/register` | Public | `RegisterPage` (shows "awaiting administrator approval" state after `201`) |
| `/unauthorized` | Authenticated | `UnauthorizedPage` |
| `/account` | `ADMIN`, `TEACHER`, `STUDENT`, `GUARDIAN` | `ProfileSettingsPage` (`GET/PATCH /api/users/{id}` for `name`, `email`, `password`) |
| `/admin` | `ADMIN` | `AdminDashboardPage` |
| `/admin/users` | `ADMIN` | `UsersManagementPage` (approval, role + profile linking, active toggle) |
| `/admin/academic-years` | `ADMIN` | `AcademicYearsPage` & `AcademicPeriodsPage` |
| `/admin/structure` | `ADMIN` | `EducationLevelsPage`, `EducationProgramsPage`, `SpecializationsPage` |
| `/admin/classes` | `ADMIN` | `SchoolClassesPage`, `SubjectsPage`, `ClassSubjectsPage` |
| `/admin/students` | `ADMIN` | `StudentsPage`, `GuardiansPage`, `StudentGuardiansPage`, `EnrollmentsPage` |
| `/admin/teachers` | `ADMIN` | `TeachersPage`, `TeacherAssignmentsPage` |
| `/admin/assessments` | `ADMIN` | `GradingScalesPage`, `AssessmentTypesPage`, `AssessmentsPage` |
| `/admin/grades` | `ADMIN` | `GradesPage`, `GradeHistoriesPage`, `GradeValidationsPage` |
| `/admin/deliberations` | `ADMIN` | `DeliberationsPage`, `DeliberationDetailPage` (proposals review + official results) |
| `/admin/report-cards` | `ADMIN` | `ReportCardsPage`, `ReportCardDetailPage` (generate, edit comments, publish, delete draft) |
| `/teacher` | `TEACHER` | `TeacherDashboardPage` |
| `/teacher/deliberation-proposals` | `TEACHER` | `TeacherProposalsPage` (`GET/POST/PATCH /api/deliberation-results`) |
| `/teacher/report-card-comments` | `TEACHER` | `TeacherReportCardCommentPage` (`PATCH /api/report-card-items/{id}`) |
| `/student` | `STUDENT` | `StudentDashboardPage` |
| `/guardian` | `GUARDIAN` | `GuardianDashboardPage` |

---

## 3. Page & Dashboard Structure by Role

### 3.1 `ADMIN` Portal (Fully Supported by Backend)
- **Admin Dashboard (`/admin`)**: Quick navigation cards and summary counters derived from paginated index totals (`meta.total` / `total` on `users`, `students`, `teachers`, `school-classes`, `deliberations`, `report-cards`, `grade-validations`) and active academic year indicator.
- **User Accounts & Approval (`/admin/users`)**:
  - Paginated table of users showing `role`, `account_status` (`PENDING`, `APPROVED`, `REJECTED`), `is_active`.
  - **Approval Modal**: Selecting `APPROVED` reveals required `role` selector; when `TEACHER`, `STUDENT`, or `GUARDIAN` is chosen, loads unlinked profiles from `/api/teachers`, `/api/students`, or `/api/guardians` (`user_id === null`) for `profile_id` selection.
  - **Reject / Reset / Toggle Active**: `REJECTED` or `PENDING` (only from non-`APPROVED`), and independent `is_active` switch.
- **Academic Setup**:
  - **Years & Periods**: Create/activate academic year (with warning that activating deactivates the current active year), manage non-overlapping periods bounded by year dates.
  - **Levels, Programs & Specializations**: CRUD tables; enforces strict boolean `is_active` for programs & specializations; displays `display_order`.
  - **Classes & Subjects**: Class builder linking level + optional program + specialization (filtered by selected program) + academic year + section; subject catalog; `ClassSubject` assignment with positive integer `coefficient`.
- **People & Enrollment**:
  - **Students & Guardians**: Profiles CRUD (`user_id` omitted as prohibited), `StudentGuardian` linking modal with 12 relationship enums and `is_primary_contact` toggle.
  - **Enrollments**: Student + Academic Year + filtered Class (matching year) + `student_matricule` + `enrollment_type` + `status` (`ended_at` conditionally shown/required when status is not `ACTIVE`).
  - **Teachers & Assignments**: Teacher profiles CRUD + assigning teachers to `ClassSubject` pairs.
- **Assessment & Grading**:
  - **Scales, Types & Assessments**: Scale min/max decimal inputs, assessment configuration enforcing class/year/period/class-subject alignment.
  - **Grades & Audit History**: Grade table with dynamic `score` input (enabled & capped at `assessment.max_score` only when `status === 'GRADED'`, cleared/disabled otherwise). Updating score/status prompts for mandatory `reason` (min 3 chars). Dedicated read-only `GradeHistories` audit log view.
  - **Grade Validations**: Submit assessment for validation (`POST /api/grade-validations`), approve/reject pending validations submitted by another admin (`PUT/PATCH`).
- **Deliberation & Report Cards**:
  - **Deliberations**: Create `DRAFT`/`COMPLETED` deliberation for `(academic_period_id, class_id)` with date inside period bounds.
  - **Deliberation Results Workspace**: View teacher proposals (`PENDING`/`ACCEPTED`/`REJECTED`), accept (with optional agreed average 0â€“20) or reject proposals, delete rejected/pending proposals in `DRAFT`, and trigger `Create Official Result` once all pending proposals are resolved and all assessed subjects have an accepted proposal.
  - **Report Cards Workspace**: Generate `DRAFT` report card from a `COMPLETED` deliberation (`POST /api/report-cards`), view subject snapshot items, edit `teacher_comment` (`PATCH /api/report-card-items/{id}`), publish (`POST /api/report-cards/{id}/publish`), or delete `DRAFT` cards.

### 3.2 `TEACHER` Portal (Supported)
- **Supported Workflows**:
  - **My Deliberation Proposals (`/teacher/deliberation-proposals`)**: Lists own proposals (`GET /api/deliberation-results`), displays calculated `average` and `status`, allows editing `comments` on own `PENDING` proposals in `DRAFT` deliberations (`PATCH /api/deliberation-results/{id}`), and submitting proposals (`POST /api/deliberation-results`).
  - **Report Card Item Comments (`/teacher/report-card-comments`)**: Allows updating `teacher_comment` (`PATCH /api/report-card-items/{id}`) on draft report cards for assigned subjects.
  - **Account Settings (`/account`)**: View & update own `name`, `email`, `password`.
- Use `/api/teacher/assignments`, `/enrollments`, `/assessments`, `/grades`, `/grade-histories`, `/grade-validations`, `/deliberations`, and `/report-cards` for scoped workflows; see `FRONTEND_API_INTEGRATION.md` for paths and filters. Access is limited to the authenticated teacher's active assignments. Grade edits require a reason; teachers submit but do not review validations.

### 3.3 `STUDENT` & `GUARDIAN` Portals (Supported)
- **Currently Supported**:
  - Authentication (`login`, `register`, `logout`, `/api/user`) and **Account Settings (`/account`)** (`GET/PATCH /api/users/{id}`).
- Student pages use `/api/student/profile`, `/enrollments`, `/grades`, `/deliberation-results`, and `/report-cards`, plus the documented detail routes. Data is always scoped to the linked student profile.
- Guardian pages use `/api/guardian/students` and `/api/guardian/students/{student}` followed by nested enrollments, grades, official deliberation results, and report cards. The backend verifies the guardian-student link on every nested request.
- Both roles see official results from COMPLETED deliberations and PUBLISHED report cards only; do not display teacher proposals or DRAFT cards.

---

## 4. API Integration Strategy (Axios + TanStack Query)

### 4.1 Vite Proxy & Axios Client
- Configure `vite.config.ts` server proxy (`/api` -> `http://127.0.0.1:8000`) to avoid CORS issues during local development; use `VITE_API_BASE_URL` (default `/api`) in `axiosClient.ts`.
- Request interceptor attaches `Authorization: Bearer <token>` and `Accept: application/json`.
- Response interceptor handles `401` by clearing stored auth state and redirecting to `/login`.

### 4.2 Normalizing Inconsistent Backend Envelopes
Create pure helper functions in `src/api/normalizers.ts` so UI components always receive clean, consistent types:
- **`unwrapPaginator<T>(responseData, wrapperKey?)`**:
  - If `wrapperKey` is provided (e.g., `'students'`, `'academic_years'`, `'assessments'`, `'deliberation_results'`, `'school_classes'`, `'academic_periods'`), extracts `responseData[wrapperKey]`.
  - Otherwise returns `responseData` directly as `PaginatedResponse<T>`.
- **`unwrapItem<T>(responseData, key)`**:
  - Reads `responseData[key]` (supports `'data'` for `Teacher`, `TeacherAssignment`, `Grade`, `GradeHistory`, `GradeValidation`, `ReportCard`, `ReportCardItem`, and snake_case keys for all other controllers).

### 4.3 Pagination and Query Filters
Most admin `index` endpoints use `?page=<n>` (15 rows/page, or 20 for users) without general search/sort/`per_page` filters. Portal-specific filters are documented in `FRONTEND_API_INTEGRATION.md`:
- Use TanStack Query `placeholderData: keepPreviousData` for smooth pagination.
- For dropdown selectors in Admin forms (e.g., selecting an `AcademicYear`, `SchoolClass`, or `Enrollment`), build a small `fetchAllPages` utility (iterating `last_page` with `staleTime` caching) so dependent dropdowns don't miss items beyond page 1. Keep pagination on main data tables.

### 4.4 Error Parsing (`errorParser.ts`)
- Parse `422` `errors` dictionary (`Record<string, string[]>`):
  - Map field-level errors directly to form inputs.
  - Surface service-level keys (`deliberation_result`, `report_card`, `account_status`, `profile_id`, `role`, `status`) in a prominent `ValidationErrorsAlert` banner inside the active form/modal.
- Parse `403`, `405`, `409`, and `422` `{ message }` responses into toast/alert notifications.

---

## 5. State Management Approach

1. **Server State (TanStack Query v5)**:
   - Manages all API fetching, caching, pagination, and mutations.
   - Use a centralized `queryKeys.ts` factory (e.g., `queryKeys.students.list(page)`, `queryKeys.deliberationResults.detail(id)`).
   - On mutations, invalidate relevant query keys (e.g., updating a `Grade` invalidates `grades` and `gradeHistories`; publishing a `ReportCard` invalidates `reportCards` and `reportCardItems`; activating an `AcademicYear` invalidates all `academicYears`).
2. **Auth & Session State (React Context)**:
   - `AuthContext` holds `{ user, token, isAuthenticated, isLoading, login, logout, refreshUser }`.
   - Clears `queryClient.clear()` on logout so no cached admin/teacher data persists across sessions.
3. **UI & Form State (Local Component State)**:
   - Modals, active tabs, client-side table filtering on current page, and controlled form state stay local to pages/components.

---

## 6. Reusable Components

- **Layout**: `AppShell` (role-aware sidebar navigation), `PageHeader` (title, description, primary action slot), `RoleBadge`, `StatusBadge` (unified color mapping for `PENDING`, `APPROVED`, `REJECTED`, `DRAFT`, `COMPLETED`, `PUBLISHED`, `GRADED`, `ABSENT`, `EXCUSED`, `EXEMPTED`, `ACTIVE`, `PASSED`, `REPEATED`, `CONDITIONAL`).
- **Data Display**: `PaginatedTable<T>` (supports Laravel `current_page`, `last_page`, `total`, `from`, `to`), `KeyValueGrid`, `EmptyState`, `LoadingSpinner`.
- **Forms & Feedback**: `Modal`, `ConfirmDialog` (for `409`-guarded deletes and irreversible actions like publishing report cards or approving accounts), `FormField` (label, input/select/textarea, inline error), `ValidationErrorsAlert`, `ToastProvider`.

---

## 7. Suggested Implementation Order

### Phase 1 â€” Foundation & Auth (Core Infrastructure)
1. Initialize Vite + React + TypeScript + Tailwind CSS + React Router + TanStack Query + Axios in `frontend/`.
2. Implement `axiosClient.ts`, `normalizers.ts`, `errorParser.ts`, and `constants.ts`.
3. Implement `AuthContext`, `ProtectedRoute`, `RoleRoute`, `PublicOnlyRoute`, `LoginPage`, `RegisterPage`, `UnauthorizedPage`, and `ProfileSettingsPage` (`/account`).

### Phase 2 â€” Layout & Shared UI Kit
4. Build `AppShell` with role-filtered sidebar, `PageHeader`, `PaginatedTable`, `Modal`, `ConfirmDialog`, `StatusBadge`, `FormField`, and `ValidationErrorsAlert`.

### Phase 3 â€” Admin Master Data & People Management
5. **User Management** (`/admin/users`): List, approve + role/profile linking, reject, activate/deactivate.
6. **Academic Structure**: Academic Years & Periods -> Education Levels, Programs & Specializations -> School Classes, Subjects & Class-Subjects.
7. **People & Assignments**: Students, Guardians, Student-Guardian links -> Enrollments -> Teachers & Teacher Assignments.

### Phase 4 â€” Admin Assessment, Grading & Validation Workflows
8. Grading Scales & Assessment Types -> Assessments (with cascading year/class/period/class-subject selectors).
9. Grades CRUD (conditional `score` vs `status`, mandatory `reason` on value change) + Grade Histories audit viewer + Grade Validations submit/review workflow.

### Phase 5 â€” Deliberations, Report Cards & Teacher Portal
10. Admin Deliberations CRUD + Deliberation Results review & official result creation workspace.
11. Admin Report Cards generation, item comment editing, and publication workflow.
12. Teacher Portal (assignments, enrollments, assessments, grades, histories, validations, deliberations, report cards, proposals, and comments) plus student and guardian academic portals using their documented scoped endpoints.

### Phase 6 â€” Polish & Verification
13. End-to-end manual walkthrough against the live Laravel backend for every role (`ADMIN`, `TEACHER`, `STUDENT`, `GUARDIAN`), verifying all `422` validation rules, `409` delete guards, and responsive Tailwind layouts.
