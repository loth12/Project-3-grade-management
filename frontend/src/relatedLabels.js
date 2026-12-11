function fullName(record) {
  if (!record || typeof record !== 'object') return ''
  return [record.first_name, record.last_name].filter(Boolean).join(' ') || record.name || record.full_name || record.email || ''
}

export function schoolClassName(record) {
  if (!record || typeof record !== 'object') return ''
  if (record.name || record.title) return record.name || record.title
  const level = record.education_level?.name || record.educationLevel?.name
  const section = record.section
  const core = [level, section].filter(Boolean).join(' ')
  const program = record.education_program?.name || record.educationProgram?.name
  const specialization = record.specialization?.name
  return [core, specialization, program && program !== level ? program : ''].filter(Boolean).join(' · ')
}

function classSubjectName(classSubject) {
  if (!classSubject) return ''
  const schoolClass = classSubject.school_class || classSubject.schoolClass
  const subject = classSubject.subject
  return [schoolClassName(schoolClass), subject?.name].filter(Boolean).join(' · ')
}

function enrollmentName(enrollment) {
  if (!enrollment) return ''
  const student = fullName(enrollment.student)
  return student || enrollment.student_matricule || enrollment.student?.student_matricule || schoolClassName(enrollment.school_class || enrollment.schoolClass)
}

function deliberationName(deliberation) {
  if (!deliberation) return ''
  const schoolClass = schoolClassName(deliberation.school_class || deliberation.schoolClass)
  const period = (deliberation.academic_period || deliberation.academicPeriod)?.name
  const date = deliberation.deliberation_date
  return [schoolClass, period, date].filter(Boolean).join(' · ')
}

export function relatedDisplay(record, field, fallback = record?.[field]) {
  if (!record || !field) return fallback
  const grade = record.grade
  const schoolClass = record.school_class || record.schoolClass || record.assessment?.school_class || record.assessment?.schoolClass || grade?.school_class || grade?.schoolClass
  const enrollment = record.enrollment || grade?.enrollment
  const assessment = record.assessment || grade?.assessment
  const classSubject = record.class_subject || record.classSubject || assessment?.class_subject || assessment?.classSubject
  const deliberation = record.deliberation

  const related = {
    class_id: schoolClass || classSubject?.school_class || classSubject?.schoolClass || assessment?.school_class || assessment?.schoolClass,
    class_subject_id: classSubject,
    subject_id: record.subject || classSubject?.subject || classSubject?.subject,
    teacher_id: record.teacher,
    student_id: record.student || enrollment?.student,
    academic_year_id: record.academic_year || schoolClass?.academic_year || schoolClass?.academicYear || classSubject?.school_class?.academic_year || classSubject?.schoolClass?.academicYear,
    academic_period_id: record.academic_period || deliberation?.academic_period || deliberation?.academicPeriod,
    enrollment_id: enrollment,
    assessment_id: assessment,
    deliberation_id: deliberation,
    grade_id: record.grade,
    changed_by: record.changed_by && typeof record.changed_by === 'object' ? record.changed_by : record.changedBy,
    submitted_by: record.submitter || (record.submitted_by && typeof record.submitted_by === 'object' ? record.submitted_by : null) || record.submitted_by_user || record.submittedBy,
    validated_by: record.validator || (record.validated_by && typeof record.validated_by === 'object' ? record.validated_by : null) || record.validatedBy,
    published_by: record.publisher || record.publishedBy,
    education_level_id: record.education_level,
    education_program_id: record.education_program,
    specialization_id: record.specialization,
    grading_scale_id: record.grading_scale,
    assessment_type_id: record.assessment_type,
  }[field]

  if (!related || typeof related !== 'object') return fallback
  if (field === 'class_id') return schoolClassName(related) || fallback
  if (field === 'class_subject_id') return classSubjectName(related) || fallback
  if (field === 'subject_id' || field === 'grading_scale_id' || field === 'assessment_type_id' || field === 'education_level_id' || field === 'education_program_id' || field === 'specialization_id') return related.name || related.title || fallback
  if (field === 'student_id' || field === 'teacher_id' || field.endsWith('_by')) return fullName(related) || fallback
  if (field === 'academic_year_id' || field === 'academic_period_id') return related.name || fallback
  if (field === 'enrollment_id') return enrollmentName(related) || fallback
  if (field === 'assessment_id') return related.title || related.name || fallback
  if (field === 'deliberation_id') return deliberationName(related) || fallback
  if (field === 'grade_id') return enrollmentName(related.enrollment) || related.assessment?.title || fallback
  return fallback
}
