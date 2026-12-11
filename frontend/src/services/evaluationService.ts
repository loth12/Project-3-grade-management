import {
  AdminDashboardStats,
  Assessment,
  Deliberation,
  DeliberationDecision,
  Grade,
  Notification,
  ReportCard,
  Result,
  StatisticsOverview,
  UserRole,
  WorkflowStatus,
} from '../types/domain';
import { delay, generateId, getDb } from './apiAdapter';

/* ==========================================================================
   EVALUATION, GRADES, RESULTS, REPORT CARDS, STATISTICS & NOTIFICATIONS
   Note: Academic calculations & statistics are provided by the backend/mock API.
   ========================================================================== */

export const assessmentService = {
  async getAssessments(filters?: {
    classId?: string;
    subjectId?: string;
    teacherId?: string;
    academicYearId?: string;
    semesterId?: string;
    status?: WorkflowStatus;
  }): Promise<Assessment[]> {
    await delay();
    return getDb().assessments.filter(
      (a) =>
        (!filters?.classId || a.classId === filters.classId) &&
        (!filters?.subjectId || a.subjectId === filters.subjectId) &&
        (!filters?.teacherId || a.teacherId === filters.teacherId) &&
        (!filters?.academicYearId || a.academicYearId === filters.academicYearId) &&
        (!filters?.semesterId || a.semesterId === filters.semesterId) &&
        (!filters?.status || a.status === filters.status)
    );
  },

  async createAssessment(data: Omit<Assessment, 'id'>): Promise<Assessment> {
    await delay(160);
    const item: Assessment = { ...data, id: generateId('ass') };
    getDb().assessments.unshift(item);
    return item;
  },

  async updateAssessment(id: string, data: Partial<Assessment>): Promise<Assessment> {
    await delay(140);
    const db = getDb();
    const idx = db.assessments.findIndex((a) => a.id === id);
    if (idx === -1) throw new Error('Évaluation introuvable.');
    db.assessments[idx] = { ...db.assessments[idx], ...data };
    return db.assessments[idx];
  },
};

export const gradeService = {
  async getGradesByAssessment(assessmentId: string): Promise<Grade[]> {
    await delay();
    return getDb().grades.filter((g) => g.assessmentId === assessmentId);
  },

  async getGradesByStudent(studentId: string): Promise<Grade[]> {
    await delay();
    return getDb().grades.filter((g) => g.studentId === studentId);
  },

  async saveGradesDraft(
    assessmentId: string,
    entries: { studentId: string; score: number | null; isAbsent: boolean; comment?: string }[]
  ): Promise<Grade[]> {
    await delay(180);
    const db = getDb();
    const assessment = db.assessments.find((a) => a.id === assessmentId);
    if (!assessment) throw new Error('Évaluation introuvable.');
    if (assessment.status === 'VALIDATED') {
      throw new Error('Cette évaluation est déjà validée et ne peut plus être modifiée.');
    }

    const now = new Date().toISOString().slice(0, 10);
    const saved: Grade[] = [];
    for (const entry of entries) {
      const existing = db.grades.find(
        (g) => g.assessmentId === assessmentId && g.studentId === entry.studentId
      );
      if (existing) {
        existing.score = entry.isAbsent ? null : entry.score;
        existing.isAbsent = entry.isAbsent;
        existing.comment = entry.comment;
        existing.status = 'DRAFT';
        existing.updatedAt = now;
        saved.push(existing);
      } else {
        const created: Grade = {
          id: generateId('grd'),
          assessmentId,
          studentId: entry.studentId,
          score: entry.isAbsent ? null : entry.score,
          isAbsent: entry.isAbsent,
          comment: entry.comment,
          status: 'DRAFT',
          updatedAt: now,
        };
        db.grades.push(created);
        saved.push(created);
      }
    }
    return saved;
  },

  async submitGrades(assessmentId: string): Promise<void> {
    await delay(180);
    const db = getDb();
    const assessment = db.assessments.find((a) => a.id === assessmentId);
    if (!assessment) throw new Error('Évaluation introuvable.');
    assessment.status = 'SUBMITTED';
    db.grades
      .filter((g) => g.assessmentId === assessmentId)
      .forEach((g) => {
        g.status = 'SUBMITTED';
      });
    db.notifications.unshift({
      id: generateId('notif'),
      recipientRole: 'ADMIN',
      title: 'Notes soumises pour validation',
      message: `Les notes de "${assessment.title}" ont été soumises pour validation administrative.`,
      type: 'GRADE_VALIDATION',
      isRead: false,
      createdAt: new Date().toISOString(),
      targetRoute: '/admin/grades',
    });
  },

  async validateGrades(assessmentId: string): Promise<void> {
    await delay(180);
    const db = getDb();
    const assessment = db.assessments.find((a) => a.id === assessmentId);
    if (!assessment) throw new Error('Évaluation introuvable.');
    assessment.status = 'VALIDATED';
    db.grades
      .filter((g) => g.assessmentId === assessmentId)
      .forEach((g) => {
        g.status = 'VALIDATED';
      });
    db.notifications.unshift({
      id: generateId('notif'),
      recipientRole: 'TEACHER',
      title: 'Notes validées',
      message: `Les notes de "${assessment.title}" ont été validées par l'administration.`,
      type: 'GRADE_VALIDATION',
      isRead: false,
      createdAt: new Date().toISOString(),
      targetRoute: '/teacher/grades',
    });
  },
};

export const resultService = {
  async getResults(filters?: {
    studentId?: string;
    classId?: string;
    academicYearId?: string;
    semesterId?: string;
  }): Promise<Result[]> {
    await delay();
    return getDb().results.filter(
      (r) =>
        (!filters?.studentId || r.studentId === filters.studentId) &&
        (!filters?.classId || r.classId === filters.classId) &&
        (!filters?.academicYearId || r.academicYearId === filters.academicYearId) &&
        (!filters?.semesterId || r.semesterId === filters.semesterId)
    );
  },

  async getDeliberations(filters?: { classId?: string; academicYearId?: string; semesterId?: string }): Promise<Deliberation[]> {
    await delay();
    return getDb().deliberations.filter(
      (d) =>
        (!filters?.classId || d.classId === filters.classId) &&
        (!filters?.academicYearId || d.academicYearId === filters.academicYearId) &&
        (!filters?.semesterId || d.semesterId === filters.semesterId)
    );
  },

  async updateDeliberationDecision(
    deliberationId: string,
    studentId: string,
    decision: DeliberationDecision
  ): Promise<Deliberation> {
    await delay(160);
    const db = getDb();
    const delib = db.deliberations.find((d) => d.id === deliberationId);
    if (!delib) throw new Error('Délibération introuvable.');
    const entry = delib.studentDecisions.find((sd) => sd.studentId === studentId);
    if (entry) {
      entry.decision = decision;
    }
    const res = db.results.find(
      (r) =>
        r.studentId === studentId &&
        r.academicYearId === delib.academicYearId &&
        r.semesterId === delib.semesterId
    );
    if (res) {
      res.deliberationDecision = decision;
    }
    return delib;
  },
};

export const reportCardService = {
  async getReportCards(filters?: {
    studentId?: string;
    classId?: string;
    academicYearId?: string;
    semesterId?: string;
  }): Promise<ReportCard[]> {
    await delay();
    return getDb().reportCards.filter(
      (rc) =>
        (!filters?.studentId || rc.studentId === filters.studentId) &&
        (!filters?.classId || rc.classId === filters.classId) &&
        (!filters?.academicYearId || rc.academicYearId === filters.academicYearId) &&
        (!filters?.semesterId || rc.semesterId === filters.semesterId)
    );
  },
};

export const notificationService = {
  async getNotifications(role: UserRole): Promise<Notification[]> {
    await delay();
    return getDb().notifications.filter(
      (n) => !n.recipientRole || n.recipientRole === role
    );
  },

  async markAsRead(id: string): Promise<void> {
    await delay(80);
    const notif = getDb().notifications.find((n) => n.id === id);
    if (notif) notif.isRead = true;
  },

  async markAllAsRead(role: UserRole): Promise<void> {
    await delay(100);
    getDb()
      .notifications.filter((n) => !n.recipientRole || n.recipientRole === role)
      .forEach((n) => {
        n.isRead = true;
      });
  },
};

export const statisticsService = {
  async getAdminDashboardStats(): Promise<AdminDashboardStats> {
    await delay();
    const db = getDb();
    const currentYearId = db.settings.currentAcademicYearId;
    const currentClasses = db.classes.filter((c) => c.academicYearId === currentYearId);
    const pendingValidationsCount = db.assessments.filter((a) => a.status === 'SUBMITTED').length;

    return {
      totalStudents: db.students.length,
      totalTeachers: db.teachers.length,
      totalClasses: currentClasses.length,
      overallPassRate: 84.5, // Backend-provided KPI
      pendingValidationsCount,
      upcomingAssessmentsCount: db.assessments.filter((a) => a.status === 'DRAFT').length,
      performanceByClass: [
        { className: '2nde A', average: 13.21, passRate: 82 },
        { className: '2nde B', average: 12.64, passRate: 78 },
        { className: '1ère S1', average: 14.35, passRate: 91 },
        { className: 'Terminale L', average: 13.88, passRate: 87 },
      ],
      recentActivities: [
        { id: 'act-1', label: 'Soumission des notes — Interrogation Écrite (2nde A)', timestamp: 'Il y a 2 heures', category: 'Évaluation' },
        { id: 'act-2', label: 'Publication des bulletins du Semestre 1 (2nde A)', timestamp: 'Hier à 17:40', category: 'Bulletins' },
        { id: 'act-3', label: 'Inscription confirmée — Yanis Berrada (2nde B)', timestamp: 'Il y a 3 jours', category: 'Scolarité' },
        { id: 'act-4', label: 'Validation du conseil de classe préparatoire (1ère S1)', timestamp: 'Il y a 5 jours', category: 'Délibération' },
      ],
    };
  },

  async getStatisticsOverview(_academicYearId?: string): Promise<StatisticsOverview> {
    await delay();
    return {
      schoolAverage: 13.52,
      passRate: 84.5,
      failureRate: 15.5,
      classAverages: [
        { classId: 'cls-2a', className: '2nde A', average: 13.21, passRate: 82 },
        { classId: 'cls-2b', className: '2nde B', average: 12.64, passRate: 78 },
        { classId: 'cls-1s1', className: '1ère S1', average: 14.35, passRate: 91 },
        { classId: 'cls-tl', className: 'Terminale L', average: 13.88, passRate: 87 },
      ],
      subjectAverages: [
        { subjectId: 'sub-math', subjectName: 'Mathématiques', average: 13.6 },
        { subjectId: 'sub-fr', subjectName: 'Français', average: 13.3 },
        { subjectId: 'sub-pc', subjectName: 'Physique-Chimie', average: 12.9 },
        { subjectId: 'sub-hg', subjectName: 'Histoire-Géographie', average: 13.0 },
        { subjectId: 'sub-ang', subjectName: 'Anglais', average: 14.2 },
      ],
      gradeDistribution: [
        { range: '0 - 8', count: 6 },
        { range: '8 - 10', count: 12 },
        { range: '10 - 12', count: 24 },
        { range: '12 - 14', count: 31 },
        { range: '14 - 16', count: 22 },
        { range: '16 - 20', count: 14 },
      ],
      performanceTrend: [
        { period: '2024-2025 S1', average: 12.75, passRate: 79 },
        { period: '2024-2025 S2', average: 13.05, passRate: 81 },
        { period: '2025-2026 S1', average: 13.18, passRate: 82 },
        { period: '2025-2026 S2', average: 13.42, passRate: 84 },
        { period: '2026-2027 S1', average: 13.52, passRate: 84.5 },
      ],
    };
  },
};
