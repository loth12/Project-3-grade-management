import { test, expect } from '@playwright/test'

test('teacher sees a submitted deliberation proposal in the wrapped results list', async ({ page }) => {
  let proposal = null
  let submittedPayload = null
  const classInfo = { id: 41, section: 'A', education_level: { id: 4, name: 'Sixième' } }
  const createdProposal = {
    id: 91,
    deliberation_id: 51,
    enrollment_id: 61,
    class_subject_id: 71,
    status: 'PENDING',
    comments: 'Teacher proposal',
    submitted_by: 8,
    deliberation: { id: 51, deliberation_date: '2026-12-10', academic_period: { id: 3, name: 'First Term' }, school_class: classInfo },
    enrollment: { id: 61, student_matricule: 'M-61', student: { id: 6, first_name: 'Marie', last_name: 'Martin' }, school_class: classInfo },
    class_subject: { id: 71, school_class: classInfo, subject: { id: 9, name: 'Mathématiques' } },
  }

  await page.addInitScript(() => localStorage.setItem('sgms_token', 'route-smoke:TEACHER'))
  await page.route('**/api/**', async (route) => {
    const request = route.request()
    const path = new URL(request.url()).pathname.replace(/^\/api/, '')

    if (request.method() === 'GET' && path === '/user') {
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ user: { id: 8, name: 'Jean Dupont', role: 'TEACHER', account_status: 'APPROVED' } }) })
    }

    if (request.method() === 'GET' && path === '/deliberation-results') {
      const data = proposal ? [proposal] : []
      return route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ deliberation_results: { current_page: 1, data, last_page: 1, per_page: 15, total: data.length } }),
      })
    }

    if (request.method() === 'POST' && path === '/deliberation-results') {
      submittedPayload = request.postDataJSON()
      proposal = createdProposal
      return route.fulfill({ status: 201, contentType: 'application/json', body: JSON.stringify({ deliberation_result: createdProposal }) })
    }

    return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) })
  })

  await page.goto('/teacher/deliberationResults')
  await expect(page.locator('.page-wrap')).toContainText('No data available yet.')
  await page.getByRole('button', { name: 'Submit proposal' }).click()
  const ids = page.locator('.modal-panel input[type="number"]')
  await ids.nth(0).fill('51')
  await ids.nth(1).fill('61')
  await ids.nth(2).fill('71')
  await page.getByLabel('Comments').fill('Teacher proposal')
  await page.getByRole('button', { name: 'Save changes' }).click()

  await expect.poll(() => submittedPayload).toMatchObject({
    deliberation_id: '51',
    enrollment_id: '61',
    class_subject_id: '71',
    comments: 'Teacher proposal',
  })
  await expect(page.locator('.page-wrap table')).toContainText('Marie Martin')
  await expect(page.locator('.page-wrap table')).toContainText('Sixième A · Mathématiques')
  await expect(page.locator('.page-wrap table')).toContainText('PENDING')
})
