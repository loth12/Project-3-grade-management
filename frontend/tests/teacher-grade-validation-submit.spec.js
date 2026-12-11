import { test, expect } from '@playwright/test'

test('teacher grade-validation creation posts the assessment ID to the validation API', async ({ page }) => {
  const submissions = []
  const unrelatedReportCardRequests = []

  await page.addInitScript(() => localStorage.setItem('sgms_token', 'route-smoke:TEACHER'))
  await page.route('**/api/**', async (route) => {
    const request = route.request()
    const url = new URL(request.url())
    const path = url.pathname.replace(/^\/api/, '')

    if (request.method() === 'GET' && path === '/user') {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ user: { id: 10, name: 'Teacher User', role: 'TEACHER', account_status: 'APPROVED' } }),
      })
    }

    if (request.method() === 'GET' && path === '/teacher/grade-validations') {
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ current_page: 1, data: [], last_page: 1, per_page: 15, total: 0 }),
      })
    }

    if (request.method() === 'POST' && path === '/teacher/grade-validations') {
      submissions.push(request.postDataJSON())
      return route.fulfill({
        status: 201,
        contentType: 'application/json',
        body: JSON.stringify({ data: { id: 72, assessment_id: 84, status: 'PENDING' } }),
      })
    }

    if (path.startsWith('/report-card-items/')) unrelatedReportCardRequests.push({ method: request.method(), path })
    return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) })
  })

  await page.goto('/teacher/gradeValidations')
  await page.getByRole('button', { name: 'Submit' }).click()
  await page.locator('.modal-panel input[type="number"]').fill('84')
  await page.getByRole('button', { name: 'Save' }).click()

  await expect.poll(() => submissions.length).toBe(1)
  expect(submissions[0]).toMatchObject({ assessment_id: '84' })
  expect(unrelatedReportCardRequests).toEqual([])
})
