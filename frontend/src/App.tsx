import React from 'react';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { AuthProvider, useAuth } from './contexts/AuthContext';
import { ThemeProvider } from './contexts/ThemeContext';
import { ToastProvider } from './contexts/ToastContext';
import { ROLE_DEFAULT_ROUTES } from './services/authService';
import { GuestOnlyRoute, ProtectedRoute } from './components/auth/ProtectedRoute';
import { AppLayout } from './components/layout/AppLayout';

import { LoginPage } from './pages/auth/LoginPage';
import { RegisterPage } from './pages/auth/RegisterPage';
import { ForgotPasswordPage } from './pages/auth/ForgotPasswordPage';

import { AdminDashboard } from './pages/admin/AdminDashboard';
import { StudentsPage } from './pages/admin/StudentsPage';
import { TeachersPage } from './pages/admin/TeachersPage';
import { ParentsPage } from './pages/admin/ParentsPage';
import { AcademicStructurePage } from './pages/admin/AcademicStructurePage';

import { TeacherDashboard } from './pages/teacher/TeacherDashboard';
import { StudentDashboard } from './pages/student/StudentDashboard';
import { ParentDashboard } from './pages/parent/ParentDashboard';
import { ParentChildrenPage } from './pages/parent/ParentChildrenPage';

import { AssessmentsPage } from './pages/shared/AssessmentsPage';
import { GradeEntryPage } from './pages/shared/GradeEntryPage';
import { ResultsPage } from './pages/shared/ResultsPage';
import { StatisticsPage } from './pages/shared/StatisticsPage';
import { ReportCardsPage } from './pages/shared/ReportCardsPage';
import { AcademicHistoryPage } from './pages/shared/AcademicHistoryPage';
import { StudentGradesPage } from './pages/shared/StudentGradesPage';
import { NotificationsPage } from './pages/shared/NotificationsPage';
import { ProfileSettingsPage } from './pages/shared/ProfileSettingsPage';

const RootRedirect: React.FC = () => {
  const { user, isAuthenticated } = useAuth();
  if (!isAuthenticated || !user) {
    return <Navigate to="/auth/login" replace />;
  }
  return <Navigate to={ROLE_DEFAULT_ROUTES[user.role]} replace />;
};

export const App: React.FC = () => {
  return (
    <ThemeProvider>
      <ToastProvider>
        <AuthProvider>
          <BrowserRouter>
            <Routes>
              <Route path="/" element={<RootRedirect />} />

              {/* Authentication (Guests only) */}
              <Route element={<GuestOnlyRoute />}>
                <Route path="/auth/login" element={<LoginPage />} />
                <Route path="/auth/register" element={<RegisterPage />} />
                <Route path="/auth/forgot-password" element={<ForgotPasswordPage />} />
              </Route>

              {/* Administrator Routes */}
              <Route element={<ProtectedRoute allowedRoles={['ADMIN']} />}>
                <Route element={<AppLayout />}>
                  <Route path="/admin/dashboard" element={<AdminDashboard />} />
                  <Route path="/admin/students" element={<StudentsPage />} />
                  <Route path="/admin/teachers" element={<TeachersPage />} />
                  <Route path="/admin/parents" element={<ParentsPage />} />
                  <Route path="/admin/classes" element={<AcademicStructurePage initialTab="classes" />} />
                  <Route path="/admin/series" element={<AcademicStructurePage initialTab="series" />} />
                  <Route path="/admin/subjects" element={<AcademicStructurePage initialTab="subjects" />} />
                  <Route path="/admin/academic-years" element={<AcademicStructurePage initialTab="years" />} />
                  <Route path="/admin/assessments" element={<AssessmentsPage />} />
                  <Route path="/admin/grades" element={<GradeEntryPage />} />
                  <Route path="/admin/results" element={<ResultsPage mode="results" />} />
                  <Route path="/admin/deliberations" element={<ResultsPage mode="deliberations" />} />
                  <Route path="/admin/statistics" element={<StatisticsPage />} />
                  <Route path="/admin/report-cards" element={<ReportCardsPage />} />
                  <Route path="/admin/notifications" element={<NotificationsPage />} />
                  <Route path="/admin/settings" element={<ProfileSettingsPage />} />
                </Route>
              </Route>

              {/* Teacher Routes */}
              <Route element={<ProtectedRoute allowedRoles={['TEACHER']} />}>
                <Route element={<AppLayout />}>
                  <Route path="/teacher/dashboard" element={<TeacherDashboard />} />
                  <Route path="/teacher/classes" element={<AcademicStructurePage initialTab="classes" />} />
                  <Route path="/teacher/students" element={<StudentsPage />} />
                  <Route path="/teacher/subjects" element={<AcademicStructurePage initialTab="subjects" />} />
                  <Route path="/teacher/assessments" element={<AssessmentsPage />} />
                  <Route path="/teacher/grades" element={<GradeEntryPage />} />
                  <Route path="/teacher/results" element={<ResultsPage mode="results" />} />
                  <Route path="/teacher/statistics" element={<StatisticsPage />} />
                  <Route path="/teacher/notifications" element={<NotificationsPage />} />
                  <Route path="/teacher/profile" element={<ProfileSettingsPage />} />
                </Route>
              </Route>

              {/* Student Routes */}
              <Route element={<ProtectedRoute allowedRoles={['STUDENT']} />}>
                <Route element={<AppLayout />}>
                  <Route path="/student/dashboard" element={<StudentDashboard />} />
                  <Route path="/student/grades" element={<StudentGradesPage />} />
                  <Route path="/student/averages" element={<ResultsPage mode="results" />} />
                  <Route path="/student/results" element={<ResultsPage mode="results" />} />
                  <Route path="/student/assessments" element={<AssessmentsPage />} />
                  <Route path="/student/report-cards" element={<ReportCardsPage />} />
                  <Route path="/student/history" element={<AcademicHistoryPage />} />
                  <Route path="/student/notifications" element={<NotificationsPage />} />
                  <Route path="/student/profile" element={<ProfileSettingsPage />} />
                </Route>
              </Route>

              {/* Parent Routes */}
              <Route element={<ProtectedRoute allowedRoles={['PARENT']} />}>
                <Route element={<AppLayout />}>
                  <Route path="/parent/dashboard" element={<ParentDashboard />} />
                  <Route path="/parent/children" element={<ParentChildrenPage />} />
                  <Route path="/parent/grades" element={<StudentGradesPage />} />
                  <Route path="/parent/results" element={<ResultsPage mode="results" />} />
                  <Route path="/parent/report-cards" element={<ReportCardsPage />} />
                  <Route path="/parent/history" element={<AcademicHistoryPage />} />
                  <Route path="/parent/notifications" element={<NotificationsPage />} />
                  <Route path="/parent/profile" element={<ProfileSettingsPage />} />
                </Route>
              </Route>

              <Route path="*" element={<RootRedirect />} />
            </Routes>
          </BrowserRouter>
        </AuthProvider>
      </ToastProvider>
    </ThemeProvider>
  );
};

export default App;
