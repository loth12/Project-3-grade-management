import { test, expect } from '@playwright/test'

const schoolClass = { id: 12, section: 'A', education_level: { id: 3, name: '6ème' }, academic_year: { id: 4, name: '2025–2026' } }
const subject = { id: 6, name: 'Mathématiques' }
const student = { id: 22, first_name: 'Ada', last_name: 'Lovelace', student_matricule: 'S-22' }
const classSubject = { id: 44, school_class: schoolClass, subject }
const enrollment = { id: 81, student_id: student.id, student, school_class: { id: 12, section: 'A' }, academic_year: { id: 4, name: '2025–2026' }, student_matricule: 'S-22', status: 'ACTIVE' }
const assignment = { id: 1, teacher_id: 10, class_subject_id: classSubject.id, class_subject: classSubject }
const deliberation = { id: 9, class_id: 12, school_class: { id: 12, section: 'A' }, academic_period: { id: 7, name: 'Trimestre 1' } }

function pageOf(data) { return { current_page: 1, data, last_page: 1, per_page: 15, total: data.length } }

test('teacher portal resolves assignment and academic relation IDs to names across lists', async ({ page }) => {
  const requestCounts = new Map()
  await page.addInitScript(() => localStorage.setItem('sgms_token', 'route-smoke:TEACHER'))
  await page.route('**/api/**', async (route) => {
    const request = route.request()
    const path = new URL(request.url()).pathname.replace(/^\/api/, '')
    requestCounts.set(path, (requestCounts.get(path) || 0) + 1)
    let data = pageOf([])
    if (path === '/user') data = { user: { id: 10, name: 'Teacher User', role: 'TEACHER', account_status: 'APPROVED' } }
    else if (path === '/teacher/assignments') data = pageOf([assignment])
    else if (path === '/teacher/enrollments') data = pageOf([enrollment])
    else if (path === '/teacher/assessments') data = pageOf([{ id: 50, title: 'Évaluation de mi-session', class_id: 12, class_subject_id: 44, school_class: { id: 12, section: 'A' }, class_subject: { id: 44, subject }, academic_year: { id: 4, name: '2025–2026' }, academic_period: { id: 7, name: 'Trimestre 1' } }])
    else if (path === '/teacher/grades') data = pageOf([{ id: 15, enrollment_id: 81, assessment_id: 50, enrollment, assessment: { id: 50, title: 'Évaluation de mi-session', class_subject: { id: 44, subject } }, school_class: { id: 12, section: 'A' }, status: 'GRADED', score: 18 }])
    else if (path === '/teacher/grade-histories') data = pageOf([{ id: 5, grade_id: 15, grade: { id: 15, enrollment, assessment: { title: 'Évaluation de mi-session' } }, changed_by: { id: 10, name: 'Teacher User' }, reason: 'Correction' }])
    else if (path === '/teacher/grade-validations') data = pageOf([{ id: 6, assessment_id: 50, assessment: { id: 50, title: 'Évaluation de mi-session' }, submitted_by: { id: 10, name: 'Teacher User' }, status: 'PENDING' }])
    else if (path === '/teacher/deliberations') data = pageOf([deliberation])
    else if (path === '/teacher/report-cards') data = pageOf([{ id: 31, enrollment_id: 81, enrollment, academic_period_id: 7, academic_period: { id: 7, name: 'Trimestre 1' }, overall_average: 16, class_rank: 1, status: 'DRAFT', report_card_items: [{ id: 90, subject_id: 6, coefficient: 2, average: 16, teacher_comment: '' }] }])
    else if (path === '/deliberation-results') data = pageOf([{ id: 13, deliberation_id: 9, enrollment_id: 81, class_subject_id: 44, status: 'PENDING', comments: '' }])
    else if (path.startsWith('/teacher/report-cards/31')) data = { data: { id: 31, enrollment_id: 81, enrollment, academic_period_id: 7, academic_period: { id: 7, name: 'Trimestre 1' }, overall_average: 16, class_rank: 1, status: 'DRAFT', report_card_items: [{ id: 90, subject_id: 6, coefficient: 2, average: 16, teacher_comment: '' }] } }
    await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(data) })
  })

  const cases = [
    ['/teacher/assignments', ['6ème A · Mathématiques', '2025–2026']],
    ['/teacher/enrollments', ['Ada Lovelace', 'A', '2025–2026']],
    ['/teacher/assessments', ['Évaluation de mi-session', 'A', 'Mathématiques', '2025–2026', 'Trimestre 1']],
    ['/teacher/grades', ['Ada Lovelace', 'Évaluation de mi-session']],
    ['/teacher/gradeHistories', ['Ada Lovelace', 'Teacher User']],
    ['/teacher/gradeValidations', ['Évaluation de mi-session', 'Teacher User']],
    ['/teacher/deliberations', ['A', 'Trimestre 1']],
    ['/teacher/deliberationResults', ['PENDING']],
    ['/teacher/reportCards', ['Ada Lovelace', 'Trimestre 1']],
  ]

  for (const [path, labels] of cases) {
    await page.goto(path)
    const table = page.locator('.page-wrap table')
    await expect(table).toBeVisible()
    for (const label of labels) await expect(table).toContainText(label)
  }

  await page.goto('/teacher/reportCards/31')
  await expect(page.locator('.page-wrap')).toContainText('Mathématiques')
})
