import React, { useEffect, useState } from 'react';
import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import {
  Bell,
  ChevronLeft,
  ChevronRight,
  LogOut,
  Menu,
  Moon,
  Sun,
  UserCircle,
} from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { useTheme } from '../../contexts/ThemeContext';
import { notificationService } from '../../services/evaluationService';
import { Notification } from '../../types/domain';
import { Avatar, Badge } from '../ui/Feedback';
import { Dropdown } from '../ui/Overlays';
import { ROLE_LABELS, ROLE_NAV_ITEMS } from './navigationConfig';

export const AppLayout: React.FC = () => {
  const { user, logout } = useAuth();
  const { theme, toggleTheme } = useTheme();
  const navigate = useNavigate();

  const [collapsed, setCollapsed] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  const [notifications, setNotifications] = useState<Notification[]>([]);

  useEffect(() => {
    if (!user) return;
    notificationService.getNotifications(user.role).then(setNotifications);
  }, [user]);

  if (!user) return null;

  const navItems = ROLE_NAV_ITEMS[user.role];
  const unreadCount = notifications.filter((n) => !n.isRead).length;

  const profileRoute =
    user.role === 'ADMIN' ? '/admin/settings' : `/${user.role.toLowerCase()}/profile`;
  const notifRoute = `/${user.role.toLowerCase()}/notifications`;

  const handleLogout = async () => {
    await logout();
    navigate('/auth/login', { replace: true });
  };

  // Group nav items by section
  const sections: { name: string; items: typeof navItems }[] = [];
  for (const item of navItems) {
    const secName = item.section ?? 'Navigation';
    let sec = sections.find((s) => s.name === secName);
    if (!sec) {
      sec = { name: secName, items: [] };
      sections.push(sec);
    }
    sec.items.push(item);
  }

  return (
    <div className="app-shell">
      <div
        className={`sidebar-backdrop ${mobileOpen ? 'open' : ''}`}
        onClick={() => setMobileOpen(false)}
      />

      <aside className={`app-sidebar ${collapsed ? 'collapsed' : ''} ${mobileOpen ? 'mobile-open' : ''}`}>
        <div className="sidebar-brand">
          <div className="brand-logo">
            <div className="brand-crest" style={{ fontSize: '0.78rem', letterSpacing: '0.02em' }}>IFRI</div>
            {!collapsed && (
              <div className="brand-text">
                <span className="brand-title">IFRI</span>
                <span className="brand-subtitle" style={{ fontSize: '0.64rem' }}>Projet de Gestion Scolaire</span>
              </div>
            )}
          </div>
          <button
            type="button"
            className="btn btn-ghost btn-icon"
            onClick={() => setCollapsed((c) => !c)}
            aria-label={collapsed ? 'Déplier le menu' : 'Réduire le menu'}
            title={collapsed ? 'Déplier le menu' : 'Réduire le menu'}
          >
            {collapsed ? <ChevronRight size={17} /> : <ChevronLeft size={17} />}
          </button>
        </div>

        <nav className="sidebar-nav" aria-label="Navigation principale">
          {sections.map((sec) => (
            <React.Fragment key={sec.name}>
              {!collapsed && <div className="sidebar-section-label">{sec.name}</div>}
              {sec.items.map((item) => {
                const Icon = item.icon;
                return (
                  <NavLink
                    key={item.to}
                    to={item.to}
                    onClick={() => setMobileOpen(false)}
                    className={({ isActive }) => `sidebar-link ${isActive ? 'active' : ''}`}
                    title={collapsed ? item.label : undefined}
                  >
                    <Icon size={18} />
                    {!collapsed && <span>{item.label}</span>}
                  </NavLink>
                );
              })}
            </React.Fragment>
          ))}
        </nav>

        <div className="sidebar-footer">
          {!collapsed ? (
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', fontSize: '0.78rem', color: 'var(--text-muted)' }}>
              <span>Année 2026–2027</span>
              <Badge variant="primary">Semestre 1</Badge>
            </div>
          ) : (
            <div style={{ display: 'flex', justifyContent: 'center' }}>
              <Badge variant="primary">S1</Badge>
            </div>
          )}
        </div>
      </aside>

      <div className={`app-main ${collapsed ? 'sidebar-collapsed' : ''}`}>
        <header className="app-header">
          <div className="header-left">
            <button
              type="button"
              className="btn btn-ghost btn-icon mobile-menu-btn"
              onClick={() => setMobileOpen(true)}
              aria-label="Ouvrir le menu"
            >
              <Menu size={20} />
            </button>
            <Badge variant="info">{ROLE_LABELS[user.role]}</Badge>
            <span style={{ fontSize: '0.84rem', color: 'var(--text-secondary)' }}>
              Année académique 2026–2027
            </span>
          </div>

          <div className="header-right">
            <button
              type="button"
              className="btn btn-ghost btn-icon"
              onClick={toggleTheme}
              aria-label={theme === 'dark' ? 'Passer en mode clair' : 'Passer en mode sombre'}
              title={theme === 'dark' ? 'Mode clair' : 'Mode sombre'}
            >
              {theme === 'dark' ? <Sun size={18} /> : <Moon size={18} />}
            </button>

            <Dropdown
              trigger={
                <button
                  type="button"
                  className="btn btn-ghost btn-icon"
                  style={{ position: 'relative' }}
                  aria-label="Notifications"
                >
                  <Bell size={18} />
                  {unreadCount > 0 && (
                    <span
                      style={{
                        position: 'absolute',
                        top: 4,
                        right: 4,
                        width: 8,
                        height: 8,
                        borderRadius: '50%',
                        backgroundColor: 'var(--accent-primary)',
                      }}
                    />
                  )}
                </button>
              }
            >
              {(close) => (
                <div style={{ width: 290 }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '0.35rem 0.6rem' }}>
                    <strong style={{ fontSize: '0.86rem' }}>Notifications ({unreadCount})</strong>
                    <button
                      type="button"
                      className="btn btn-ghost btn-sm"
                      onClick={() => {
                        close();
                        navigate(notifRoute);
                      }}
                    >
                      Tout voir
                    </button>
                  </div>
                  <div className="dropdown-divider" />
                  {notifications.slice(0, 4).map((n) => (
                    <button
                      key={n.id}
                      type="button"
                      className="dropdown-item"
                      style={{ flexDirection: 'column', alignItems: 'flex-start', gap: 2 }}
                      onClick={async () => {
                        await notificationService.markAsRead(n.id);
                        setNotifications((prev) =>
                          prev.map((item) => (item.id === n.id ? { ...item, isRead: true } : item))
                        );
                        close();
                        if (n.targetRoute) navigate(n.targetRoute);
                      }}
                    >
                      <span style={{ fontWeight: n.isRead ? 500 : 700, fontSize: '0.82rem' }}>
                        {n.title}
                      </span>
                      <span style={{ fontSize: '0.75rem', color: 'var(--text-secondary)', whiteSpace: 'normal' }}>
                        {n.message}
                      </span>
                    </button>
                  ))}
                </div>
              )}
            </Dropdown>

            <Dropdown
              trigger={
                <button
                  type="button"
                  className="btn btn-ghost"
                  style={{ padding: '0.3rem 0.5rem', gap: '0.55rem' }}
                >
                  <Avatar firstName={user.firstName} lastName={user.lastName} size={32} />
                  <div style={{ textAlign: 'left', lineHeight: 1.2 }}>
                    <div style={{ fontSize: '0.85rem', fontWeight: 600 }}>
                      {user.firstName} {user.lastName}
                    </div>
                    <div style={{ fontSize: '0.72rem', color: 'var(--text-secondary)' }}>
                      {ROLE_LABELS[user.role]}
                    </div>
                  </div>
                </button>
              }
            >
              {(close) => (
                <>
                  <button
                    type="button"
                    className="dropdown-item"
                    onClick={() => {
                      close();
                      navigate(profileRoute);
                    }}
                  >
                    <UserCircle size={16} />
                    <span>Mon profil & paramètres</span>
                  </button>
                  <div className="dropdown-divider" />
                  <button
                    type="button"
                    className="dropdown-item"
                    style={{ color: 'var(--status-error)' }}
                    onClick={() => {
                      close();
                      handleLogout();
                    }}
                  >
                    <LogOut size={16} />
                    <span>Se déconnecter</span>
                  </button>
                </>
              )}
            </Dropdown>
          </div>
        </header>

        <main className="app-content">
          <Outlet />
        </main>
      </div>
    </div>
  );
};
