import {
  Award,
  BarChart3,
  Bell,
  BookOpen,
  Calendar,
  ClipboardCheck,
  FileSpreadsheet,
  FileText,
  GraduationCap,
  History,
  Layers,
  LayoutDashboard,
  PenSquare,
  Settings,
  UserCheck,
  UserCircle,
  Users,
} from 'lucide-react';
import { UserRole } from '../../types/domain';

export interface NavItem {
  label: string;
  to: string;
  icon: React.ComponentType<{ size?: number }>;
  section?: string;
}

export const ROLE_NAV_ITEMS: Record<UserRole, NavItem[]> = {
  ADMIN: [
    { label: 'Tableau de bord', to: '/admin/dashboard', icon: LayoutDashboard, section: 'Pilotage' },
    { label: 'Élèves', to: '/admin/students', icon: GraduationCap, section: 'Communauté' },
    { label: 'Enseignants', to: '/admin/teachers', icon: UserCheck, section: 'Communauté' },
    { label: 'Parents', to: '/admin/parents', icon: Users, section: 'Communauté' },
    { label: 'Classes', to: '/admin/classes', icon: Layers, section: 'Structure' },
    { label: 'Séries', to: '/admin/series', icon: BookOpen, section: 'Structure' },
    { label: 'Matières & Coeff.', to: '/admin/subjects', icon: BookOpen, section: 'Structure' },
    { label: 'Années scolaires', to: '/admin/academic-years', icon: Calendar, section: 'Structure' },
    { label: 'Évaluations', to: '/admin/assessments', icon: ClipboardCheck, section: 'Académique' },
    { label: 'Validation notes', to: '/admin/grades', icon: PenSquare, section: 'Académique' },
    { label: 'Résultats', to: '/admin/results', icon: FileSpreadsheet, section: 'Académique' },
    { label: 'Délibérations', to: '/admin/deliberations', icon: Award, section: 'Académique' },
    { label: 'Statistiques', to: '/admin/statistics', icon: BarChart3, section: 'Analyse' },
    { label: 'Bulletins', to: '/admin/report-cards', icon: FileText, section: 'Analyse' },
    { label: 'Notifications', to: '/admin/notifications', icon: Bell, section: 'Système' },
    { label: 'Paramètres', to: '/admin/settings', icon: Settings, section: 'Système' },
  ],
  TEACHER: [
    { label: 'Tableau de bord', to: '/teacher/dashboard', icon: LayoutDashboard, section: 'Espace Enseignant' },
    { label: 'Mes classes', to: '/teacher/classes', icon: Layers, section: 'Enseignement' },
    { label: 'Élèves', to: '/teacher/students', icon: GraduationCap, section: 'Enseignement' },
    { label: 'Matières', to: '/teacher/subjects', icon: BookOpen, section: 'Enseignement' },
    { label: 'Évaluations', to: '/teacher/assessments', icon: ClipboardCheck, section: 'Évaluation' },
    { label: 'Saisie des notes', to: '/teacher/grades', icon: PenSquare, section: 'Évaluation' },
    { label: 'Résultats', to: '/teacher/results', icon: FileSpreadsheet, section: 'Suivi' },
    { label: 'Statistiques', to: '/teacher/statistics', icon: BarChart3, section: 'Suivi' },
    { label: 'Notifications', to: '/teacher/notifications', icon: Bell, section: 'Compte' },
    { label: 'Mon profil', to: '/teacher/profile', icon: UserCircle, section: 'Compte' },
  ],
  STUDENT: [
    { label: 'Tableau de bord', to: '/student/dashboard', icon: LayoutDashboard, section: 'Mon Espace' },
    { label: 'Mes notes', to: '/student/grades', icon: PenSquare, section: 'Scolarité' },
    { label: 'Moyennes', to: '/student/averages', icon: BarChart3, section: 'Scolarité' },
    { label: 'Résultats', to: '/student/results', icon: FileSpreadsheet, section: 'Scolarité' },
    { label: 'Évaluations', to: '/student/assessments', icon: ClipboardCheck, section: 'Scolarité' },
    { label: 'Mes bulletins', to: '/student/report-cards', icon: FileText, section: 'Documents' },
    { label: 'Historique scolaire', to: '/student/history', icon: History, section: 'Documents' },
    { label: 'Notifications', to: '/student/notifications', icon: Bell, section: 'Compte' },
    { label: 'Mon profil', to: '/student/profile', icon: UserCircle, section: 'Compte' },
  ],
  PARENT: [
    { label: 'Tableau de bord', to: '/parent/dashboard', icon: LayoutDashboard, section: 'Espace Parent' },
    { label: 'Mes enfants', to: '/parent/children', icon: Users, section: 'Suivi' },
    { label: 'Notes', to: '/parent/grades', icon: PenSquare, section: 'Suivi' },
    { label: 'Résultats', to: '/parent/results', icon: FileSpreadsheet, section: 'Suivi' },
    { label: 'Bulletins', to: '/parent/report-cards', icon: FileText, section: 'Documents' },
    { label: 'Historique scolaire', to: '/parent/history', icon: History, section: 'Documents' },
    { label: 'Notifications', to: '/parent/notifications', icon: Bell, section: 'Compte' },
    { label: 'Mon profil', to: '/parent/profile', icon: UserCircle, section: 'Compte' },
  ],
};

export const ROLE_LABELS: Record<UserRole, string> = {
  ADMIN: 'Administration',
  TEACHER: 'Enseignant',
  STUDENT: 'Élève',
  PARENT: 'Parent',
};
