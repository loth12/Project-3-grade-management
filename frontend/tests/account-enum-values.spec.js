import { test, expect } from '@playwright/test'

test('French account choices display translated labels but preserve canonical values and API payloads', async ({ page }) => {
  const submitted = []
  const account = { id: 17, name: 'Jean Dupont', email: 'jean@example.test', role: 'ADMIN', account_status: 'PENDING', profile_id: null, is_active: true }

  await page.addInitScript(() => {
    localStorage.setItem('sgms_token', 'route-smoke:ADMIN')
    localStorage.setItem('sgms_language', 'fr')
  })
  await page.route('**/api/**', async (route) => {
    const request = route.request()
    const path = new URL(request.url()).pathname.replace(/^\/api/, '')
    if (request.method() === 'GET' && path === '/user') {
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ user: { ...account, role: 'ADMIN' } }) })
    }
    if (request.method() === 'GET' && path === '/users') {
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ current_page: 1, data: [account], last_page: 1, per_page: 15, total: 1 }) })
    }
    if (request.method() === 'PATCH' && path === '/users/17') {
      submitted.push(request.postDataJSON())
      return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ user: { ...account, ...request.postDataJSON() } }) })
    }
    return route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) })
  })

  await page.goto('/admin/users')
  await expect(page.locator('.page-wrap h1')).toContainText('Comptes utilisateurs')
  await page.getByTitle('Modifier').click()

  const status = page.getByLabel('État du compte')
  const role = page.getByLabel('Rôle')
  const statusLabels = { PENDING: 'EN ATTENTE', APPROVED: 'APPROUVÉ', REJECTED: 'REFUSÉ' }
  const roleLabels = { ADMIN: 'ADMINISTRATEUR', TEACHER: 'ENSEIGNANT', STUDENT: 'ÉTUDIANT', GUARDIAN: 'TUTEUR' }

  for (const [value, label] of Object.entries(statusLabels)) {
    await status.selectOption(value)
    await expect(status.locator('option:checked')).toHaveText(label)
  }
  for (const [value, label] of Object.entries(roleLabels)) {
    await role.selectOption(value)
    await expect(role.locator('option:checked')).toHaveText(label)
  }

  await status.selectOption('APPROVED')
  await role.selectOption('TEACHER')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect.poll(() => submitted.length).toBe(1)
  expect(submitted[0]).toMatchObject({ account_status: 'APPROVED', role: 'TEACHER' })
  expect(submitted[0]).not.toMatchObject({ account_status: 'APPROUVÉ', role: 'ENSEIGNANT' })
})
