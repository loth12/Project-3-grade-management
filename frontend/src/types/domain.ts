/* ==========================================================================
   CORE DOMAIN MODEL — GESTION SCOLAIRE
   Centralized TypeScript interfaces shared across all modules & services.
   ========================================================================== */

export type UserRole = 'ADMIN' | 'TEACHER' | 'STUDENT' | 'PARENT';

export type AccountStatus = 'ACTIVE' | 'INACTIVE' | 'SUSPENDED';

export type WorkflowStatus = 'DRAFT' | 'SUBMITTED' | 'VALIDATED';

export type DeliberationDecision = 'ADMITTED' | 'FAILED' | 'PENDING' | 'OTHER';

export type AssessmentType = 'DEVOIR' | 'INTERROGATION' | 'COMPOSITION' | 'TP';

export type NotificationType =
  | 'GRADE_VALIDATION'
  | 'REPORT_CARD'
  | 'ASSESSMENT'
  | 'ANNOUNCEMENT'
  | 'ALERT';

export interface User {
  id: string;
  firstName: string;
  lastName: string;
  email: string;
  phone?: string;
  role: UserRole;
  avatarUrl?: string;
  status: AccountStatus;
  linkedEntityId?: string; // teacherId, studentId, or parentId
}

export interface AcademicYear {
  id: string;
  label: string; // e.g., "2026-2027"
  startDate: string;
  endDate: string;
  isCurrent: boolean;
  status: 'ACTIVE' | 'ARCHIVED' | 'UPCOMING';
}

export interface Semester {
  id: string;
  academicYearId: string;
  name: string; // e.g., "Semestre 1"
  order: 1 | 2;
  startDate: string;
  endDate: string;
  isCurrent: boolean;
}

export interface Series {
  id: string;
  code: string; // e.g., "S", "L", "ES", "G"
  name: string;
  description: string;
}

export interface Class {
  id: string;
  name: string; // e.g., "2nde A", "1ère S1", "Terminale L"
  level: string; // e.g., "Seconde", "Première", "Terminale"
  seriesId: string;
  academicYearId: string;
  capacity: number;
  room: string;
  headTeacherId?: string;
}

export interface Subject {
  id: string;
  code: string;
  name: string;
  department: string;
  defaultCoefficient: number;
}

export interface ClassSubject {
  id: string;
  classId: string;
  subjectId: string;
  academicYearId: string;
  coefficient: number;
}

export interface Teacher {
  id: string;
  userId: string;
  matricule: string;
  firstName: string;
  lastName: string;
  email: string;
  phone: string;
  specialty: string;
  status: AccountStatus;
  hireDate: string;
}

export interface TeacherAssignment {
  id: string;
  teacherId: string;
  classId: string;
  subjectId: string;
  academicYearId: string;
}

export interface TeacherInvitationCode {
  id: string;
  code: string;
  label?: string;
  specialty?: string;
  createdAt: string;
  usedByEmail?: string;
  usedAt?: string;
  isUsed: boolean;
}

export interface StudentEnrollment {
  academicYearId: string;
  classId: string;
  status: 'ENROLLED' | 'COMPLETED' | 'TRANSFERRED';
}

export interface Student {
  id: string;
  userId: string;
  matricule: string;
  firstName: string;
  lastName: string;
  email: string;
  phone?: string;
  dateOfBirth: string;
  gender: 'M' | 'F';
  address: string;
  status: AccountStatus;
  parentIds: string[];
  enrollments: StudentEnrollment[];
}

export interface Parent {
  id: string;
  userId: string;
  firstName: string;
  lastName: string;
  email: string;
  phone: string;
  address: string;
  profession: string;
  status: AccountStatus;
  studentIds: string[];
}

export interface Assessment {
  id: string;
  title: string;
  type: AssessmentType;
  subjectId: string;
  classId: string;
  teacherId: string;
  academicYearId: string;
  semesterId: string;
  date: string;
  maxScore: number;
  description: string;
  status: WorkflowStatus;
}

export interface Grade {
  id: string;
  assessmentId: string;
  studentId: string;
  score: number | null;
  isAbsent: boolean;
  comment?: string;
  status: WorkflowStatus;
  updatedAt: string;
}

export interface SubjectResult {
  subjectId: string;
  subjectName: string;
  coefficient: number;
  average: number; // Backend-calculated
  classAverage?: number; // Backend-calculated
  teacherAppreciation: string;
  rank?: number;
}

export interface Result {
  id: string;
  studentId: string;
  classId: string;
  academicYearId: string;
  semesterId: string;
  subjectResults: SubjectResult[];
  generalAverage: number; // Backend-calculated
  rank?: number; // Backend-calculated
  totalStudents: number;
  rankingEnabled: boolean;
  passStatus: 'PASS' | 'FAIL' | 'PENDING';
  validationStatus: 'DRAFT' | 'VALIDATED';
  deliberationDecision: DeliberationDecision;
  generalAppreciation: string;
}

export interface DeliberationStudentDecision {
  studentId: string;
  generalAverage: number;
  rank?: number;
  decision: DeliberationDecision;
  mention: string;
}

export interface Deliberation {
  id: string;
  classId: string;
  academicYearId: string;
  semesterId: string;
  date: string;
  status: 'OPEN' | 'CLOSED';
  presidentName: string;
  notes: string;
  studentDecisions: DeliberationStudentDecision[];
}

export interface ReportCard {
  id: string;
  studentId: string;
  classId: string;
  academicYearId: string;
  semesterId: string;
  resultId: string;
  schoolName: string;
  schoolMotto: string;
  schoolAddress: string;
  generatedAt: string;
  status: 'AVAILABLE' | 'PENDING';
  principalSignature: string;
  headTeacherSignature: string;
}

export interface Notification {
  id: string;
  recipientUserId?: string;
  recipientRole?: UserRole;
  title: string;
  message: string;
  type: NotificationType;
  isRead: boolean;
  createdAt: string;
  targetRoute?: string;
}

export interface SchoolSettings {
  schoolName: string;
  schoolMotto: string;
  address: string;
  phone: string;
  email: string;
  rankingEnabled: boolean;
  passingAverage: number;
  currentAcademicYearId: string;
  currentSemesterId: string;
}

/* Backend-provided Analytics & Dashboard DTOs */
export interface AdminDashboardStats {
  totalStudents: number;
  totalTeachers: number;
  totalClasses: number;
  overallPassRate: number;
  pendingValidationsCount: number;
  upcomingAssessmentsCount: number;
  performanceByClass: { className: string; average: number; passRate: number }[];
  recentActivities: { id: string; label: string; timestamp: string; category: string }[];
}

export interface StatisticsOverview {
  schoolAverage: number;
  passRate: number;
  failureRate: number;
  classAverages: { classId: string; className: string; average: number; passRate: number }[];
  subjectAverages: { subjectId: string; subjectName: string; average: number }[];
  gradeDistribution: { range: string; count: number }[];
  performanceTrend: { period: string; average: number; passRate: number }[];
}
