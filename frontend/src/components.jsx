import { useState } from 'react'
import { Link, NavLink, Outlet } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import { Activity, BookOpenCheck, ChevronDown, ChevronLeft, ChevronRight, GraduationCap, Languages, LogOut, Menu, ShieldCheck, UsersRound, X } from 'lucide-react'
import { useAuth } from './AuthContext'
import { resources } from './resourceConfig'

const portalSegment = (role, key) => role === 'STUDENT' ? ({ deliberationResults: 'deliberation-results', reportCards: 'report-cards' }[key] || key) : key
const navByRole = {
  ADMIN: [
    { title: 'accountManagement', items: [{ to: 'users', label: 'users' }] },
    { title: 'schoolSetup', items: ['academicYears','academicPeriods','educationLevels','educationPrograms','specializations','classes','subjects','classSubjects','gradingScales','assessmentTypes'].map((key) => ({ to: key, label: key })) },
    { title: 'peopleAndTeaching', items: ['students','guardians','studentGuardians','enrollments','teachers','teacherAssignments'].map((key) => ({ to: key, label: key })) },
    { title: 'evaluation', items: ['assessments','grades','gradeHistories','gradeValidations'].map((key) => ({ to: key, label: key })) },
    { title: 'academicReview', items: ['deliberations','deliberationResults','reportCards'].map((key) => ({ to: key, label: key })) },
  ],
  TEACHER: [{ title: 'teachingPortal', items: ['assignments','enrollments','assessments','grades','gradeHistories','gradeValidations','deliberations','deliberationResults','reportCards'].map((key) => ({ to: key, label: key })) }],
  STUDENT: [{ title: 'academicPortal', items: ['profile','enrollments','grades','deliberationResults','reportCards'].map((key) => ({ to: key, label: key })) }],
  GUARDIAN: [{ title: 'familyPortal', items: [{ to: 'students', label: 'myStudents' }] }],
}

export function AppShell() {
  const { t, i18n } = useTranslation()
  const { user, logout } = useAuth()
  const [mobileOpen, setMobileOpen] = useState(false)
  const groups = navByRole[user?.role] || []
  const resourcePath = (key) => resources.find((item) => item.key === key)?.endpoint || key
  async function toggleLanguage() { const lang = i18n.language === 'en' ? 'fr' : 'en'; localStorage.setItem('sgms_language', lang); await i18n.changeLanguage(lang) }
  const Sidebar = () => <aside className="sidebar">
    <Link to="/" className="brand"><span className="brand-mark"><GraduationCap size={21} /></span><span><b>{t('shortName')}</b><small>{t('appName')}</small></span></Link>
    <div className="side-profile"><span className="avatar">{(user?.name || 'U').slice(0, 1).toUpperCase()}</span><span><b>{user?.name}</b><small>{t((user?.role || 'student').toLowerCase())}</small></span><ShieldCheck size={16} className="profile-check" /></div>
    <nav className="side-nav">{groups.map((group) => <div className="nav-group" key={group.title}><p>{t(group.title)}</p>{group.items.map((item) => <NavLink key={item.to} end to={item.to === 'users' || item.to === 'students' ? `${user.role === 'GUARDIAN' ? '/guardian' : `/${user.role.toLowerCase()}`}/${item.to}` : user.role === 'ADMIN' ? `/admin/${resourcePath(item.to)}` : `/${user.role.toLowerCase()}/${portalSegment(user.role, item.to)}`} onClick={() => setMobileOpen(false)} className={({ isActive }) => `nav-link ${isActive ? 'nav-active' : ''}`}><span className="nav-dot" />{t(item.label)}</NavLink>)}</div>)}</nav>
    <div className="sidebar-foot"><button className="nav-link plain" onClick={toggleLanguage}><Languages size={16} />{t('language')} · {i18n.language.toUpperCase()}</button><button className="nav-link plain" onClick={logout}><LogOut size={16} />{t('logout')}</button></div>
  </aside>
  return <div className="app-shell">
    {mobileOpen && <button className="mobile-scrim" aria-label={t('cancel')} onClick={() => setMobileOpen(false)} />}
    <div className={mobileOpen ? 'sidebar-wrap open' : 'sidebar-wrap'}><button className="mobile-close" onClick={() => setMobileOpen(false)}><X /></button><Sidebar /></div>
    <div className="main-column"><header className="topbar"><button className="icon-button mobile-menu" onClick={() => setMobileOpen(true)}><Menu size={19} /></button><div className="top-crumb"><span className="crumb-dot" />{t(user?.role?.toLowerCase() || 'student')} <ChevronRight size={14} /> SGMS</div><div className="top-actions"><Link to="/account" className="top-user"><span className="avatar tiny">{(user?.name || 'U').slice(0, 1).toUpperCase()}</span><span>{user?.name}</span><ChevronDown size={15} /></Link></div></header><main className="page-wrap"><Outlet /></main><footer className="app-footer"><span>{t('appName')}</span><span>SGMS · {new Date().getFullYear()}</span></footer></div>
  </div>
}

export function PageHeading({ title, description, action, eyebrow }) { return <div className="page-heading"><div><div className="eyebrow">{eyebrow || 'SGMS'}</div><h1>{title}</h1>{description && <p>{description}</p>}</div>{action && <div className="heading-actions">{action}</div>}</div> }
export function Button({ children, variant = 'primary', className = '', ...props }) { return <button className={`button button-${variant} ${className}`} {...props}>{children}</button> }
export function Alert({ children, tone = 'error', className = '' }) { return <div role="alert" className={`alert alert-${tone} ${className}`}>{children}</div> }
export function EmptyState({ children }) { return <div className="empty-state"><span className="empty-icon"><Activity size={19} /></span><p>{children}</p></div> }
export function Pagination({ page, lastPage, total, onChange }) { const { t } = useTranslation(); if (lastPage <= 1) return <div className="pagination-summary">{t('recordCount', { count: total ?? 0 })}</div>; return <div className="pagination"><span>{t('pageLabel', { current: page, last: lastPage })} · {t('recordCount', { count: total ?? 0 })}</span><div><Button variant="soft" disabled={page <= 1} onClick={() => onChange(page - 1)}><ChevronLeft size={16} />{t('previous')}</Button><Button variant="soft" disabled={page >= lastPage} onClick={() => onChange(page + 1)}>{t('next')}<ChevronRight size={16} /></Button></div></div> }
export function StatCard({ label, value, icon: Icon = BookOpenCheck, accent = 'purple' }) { return <div className="stat-card"><div className={`stat-icon ${accent}`}><Icon size={19} /></div><div><span>{label}</span><strong>{value ?? '—'}</strong></div></div> }
