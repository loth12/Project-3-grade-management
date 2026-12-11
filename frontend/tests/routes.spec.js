import { test, expect } from '@playwright/test'

const adminRoutes = [
  ['/admin', 'Overview'], ['/account', 'Account settings'], ['/admin/users', 'User accounts'],
  ['/admin/academic-years', 'Academic years'], ['/admin/academic-periods', 'Academic periods'],
  ['/admin/education-levels', 'Education levels'], ['/admin/education-programs', 'Education programs'],
  ['/admin/specializations', 'Specializations'], ['/admin/school-classes', 'Classes'],
  ['/admin/subjects', 'Subjects'], ['/admin/grading-scales', 'Grading scales'],
  ['/admin/assessment-types', 'Assessment types'], ['/admin/students', 'Students'],
  ['/admin/guardians', 'Guardians'], ['/admin/student-guardians', 'Family links'],
  ['/admin/enrollments', 'Enrollments'], ['/admin/teachers', 'Teachers'],
  ['/admin/class-subjects', 'Class subjects'], ['/admin/teacher-assignments', 'Teacher assignments'],
  ['/admin/assessments', 'Assessments'], ['/admin/grades', 'Grades'],
  ['/admin/grade-histories', 'Grade history'], ['/admin/grade-validations', 'Grade validations'],
  ['/admin/deliberations', 'Deliberations'], ['/admin/deliberation-results', 'Deliberation results'],
  ['/admin/report-cards', 'Report cards'],
]
const teacherRoutes = [
  ['/teacher', 'Overview'], ['/account', 'Account settings'], ['/teacher/assignments', 'My assignments'],
  ['/teacher/enrollments', 'Enrollments'], ['/teacher/enrollments/21', 'Enrollments'],
  ['/teacher/assessments', 'Assessments'], ['/teacher/assessments/22', 'Assessments'],
  ['/teacher/grades', 'Grades'], ['/teacher/grades/23', 'Grades'],
  ['/teacher/gradeHistories', 'Grade history'], ['/teacher/gradeHistories/24', 'Grade history'],
  ['/teacher/gradeValidations', 'Grade validations'], ['/teacher/gradeValidations/25', 'Grade validations'],
  ['/teacher/deliberations', 'Deliberations'], ['/teacher/deliberations/26', 'Deliberations'],
  ['/teacher/deliberationResults', 'Deliberation results'], ['/teacher/deliberationResults/27', 'Deliberation results'],
  ['/teacher/reportCards', 'Report cards'], ['/teacher/reportCards/28', 'Report cards'],
]
const studentRoutes = [
  ['/student', 'Overview'], ['/account', 'Account settings'], ['/student/profile', 'My profile'],
  ['/student/enrollments', 'Enrollments'], ['/student/enrollments/31', 'Enrollments'],
  ['/student/grades', 'Grades'], ['/student/grades/32', 'Grades'],
  ['/student/deliberation-results', 'Deliberation results'],
  ['/student/report-cards', 'Report cards'], ['/student/report-cards/33', 'Report cards'],
]
const guardianRoutes = [
  ['/guardian', 'Overview'], ['/account', 'Account settings'], ['/guardian/students', 'My students'],
  ['/guardian/students/41', 'Student One'], ['/guardian/students/41/enrollments', 'Enrollments'],
  ['/guardian/students/41/grades', 'Grades'],
  ['/guardian/students/41/deliberation-results', 'Deliberation results'],
  ['/guardian/students/41/report-cards', 'Report cards'],
  ['/guardian/students/41/report-cards/42', 'Report cards'],
]

async function mockApi(page) {
  await page.route('**/api/**', async (route) => {
    const request = route.request()
    const url = new URL(request.url())
    const path = url.pathname.replace(/^\/api/, '')
    const authorization = request.headers().authorization || ''
    const role = authorization.split(':').at(-1) || 'ADMIN'
    let status = 200
    let data = { current_page: 1, data: [], from: null, last_page: 1, per_page: 15, to: null, total: 0 }

    if (request.method() === 'GET' && path === '/user') {
      data = { user: { id: 1, name: 'Route Smoke User', email: 'smoke@example.test', role, account_status: 'APPROVED' } }
    } else if (request.method() === 'GET' && path === '/student/profile') {
      data = { data: { id: 1, first_name: 'Student', last_name: 'One', student_matricule: 'SMOKE-1' } }
    } else if (request.method() === 'GET' && path === '/guardian/students/41') {
      data = { data: { id: 41, first_name: 'Student', last_name: 'One' } }
    } else if (request.method() === 'GET' && path.includes('/report-cards/')) {
      data = { data: { id: 42, status: 'PUBLISHED', report_card_items: [] } }
    } else if (request.method() === 'GET' && /\/(\d+)$/.test(path)) {
      data = { data: { id: Number(path.match(/\/(\d+)$/)[1]), status: 'DRAFT', report_card_items: [] } }
    } else if (request.method() === 'POST' && path === '/login') {
      const body = request.postDataJSON()
      if (body.email === 'pending@example.test') {
        status = 403
        data = { message: 'Your account has not been approved.', account_status: 'PENDING' }
      } else if (body.email === 'rejected@example.test') {
        status = 403
        data = { message: 'Your account has not been approved.', account_status: 'REJECTED' }
      } else if (body.email === 'inactive@example.test') {
        status = 403
        data = { message: 'Your account has been deactivated.' }
      } else {
        data = { token: 'route-smoke:ADMIN', user: { id: 1, name: 'Route Smoke User', role: 'ADMIN', account_status: 'APPROVED' } }
      }
    } else if (request.method() === 'POST' && path === '/register') {
      status = 201
      data = { message: 'Registration successful.', user: { id: 2, account_status: 'PENDING' } }
    }

    await route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(data) })
  })
}

async function openAs(page, role, path) {
  await page.addInitScript((token) => localStorage.setItem('sgms_token', token), `route-smoke:${role}`)
  await mockApi(page)
  await page.goto(path)
}

async function expectPageContent(page, title) {
  const main = page.locator('.page-wrap')
  await expect(main).toBeVisible()
  await expect(main.locator('h1')).toContainText(title)
  await expect(main).not.toBeEmpty()
}

test('every ADMIN route renders its intended main page', async ({ page }) => {
  await openAs(page, 'ADMIN', '/admin/academic-years')
  for (const [path, title] of adminRoutes) {
    await page.goto(path)
    await expectPageContent(page, title)
  }
})

test('every TEACHER route and detail route renders its intended main page', async ({ page }) => {
  await openAs(page, 'TEACHER', '/teacher')
  for (const [path, title] of teacherRoutes) {
    await page.goto(path)
    await expectPageContent(page, title)
  }
})

test('every STUDENT route and available detail route renders its intended main page', async ({ page }) => {
  await openAs(page, 'STUDENT', '/student')
  for (const [path, title] of studentRoutes) {
    await page.goto(path)
    await expectPageContent(page, title)
  }
})

test('every GUARDIAN route, nested route, and report-card detail renders its intended main page', async ({ page }) => {
  await openAs(page, 'GUARDIAN', '/guardian')
  for (const [path, title] of guardianRoutes) {
    await page.goto(path)
    await expectPageContent(page, title)
  }
})

test('login, registration, authorization, and fallback pages render content', async ({ page }) => {
  await mockApi(page)
  await page.goto('/login')
  await expect(page.locator('.auth-card h2')).toContainText('Welcome back')
  await page.goto('/register')
  await expect(page.locator('.auth-card h2')).toContainText('Create your account')
  await page.getByLabel('Full name').fill('New User')
  await page.getByLabel('Email address').fill('new@example.test')
  await page.getByLabel('Password', { exact: true }).fill('Password123!')
  await page.getByLabel('Confirm password').fill('Password123!')
  await page.getByRole('button', { name: 'Create account' }).click()
  await expect(page.locator('.auth-card h2')).toContainText('Registration received')
  await page.goto('/not-found')
  await expect(page.locator('.auth-card h2')).toContainText('Page not found')
  await page.goto('/an-unregistered-route')
  await expect(page.locator('.auth-card h2')).toContainText('Page not found')
})

test('login displays pending, rejected, and inactive account feedback', async ({ page }) => {
  await mockApi(page)
  await page.goto('/login')
  for (const [email, message] of [
    ['pending@example.test', 'Your account is awaiting administrator approval.'],
    ['rejected@example.test', 'Your account registration was rejected.'],
    ['inactive@example.test', 'Your account is inactive.'],
  ]) {
    await page.locator('input[type="email"]').fill(email)
    await page.locator('input[type="password"]').fill('password')
    await page.getByRole('button', { name: 'Sign in' }).click()
    await expect(page.locator('.auth-card')).toContainText(message)
  }
})

test('a wrong role reaches the rendered access-denied page; API data failures do not blank layout', async ({ page }) => {
  await openAs(page, 'TEACHER', '/admin/academic-years')
  await expect(page.locator('.auth-card h2')).toContainText('Access denied')

  const adminPage = await page.context().newPage()
  await adminPage.addInitScript(() => localStorage.setItem('sgms_token', 'route-smoke:ADMIN'))
  await adminPage.route('**/api/**', async (route) => {
    const path = new URL(route.request().url()).pathname
    const role = (route.request().headers().authorization || '').split(':').at(-1) || 'ADMIN'
    if (path.endsWith('/user')) return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ user: { id: 1, name: 'Smoke', role, account_status: 'APPROVED' } }) })
    return route.fulfill({ status: 500, contentType: 'application/json', body: JSON.stringify({ message: 'API unavailable in route smoke test' }) })
  })
  await adminPage.goto('/admin/academic-years')
  await expectPageContent(adminPage, 'Academic years')
  await expect(adminPage.locator('.page-wrap [role="alert"]')).toBeVisible()
})
