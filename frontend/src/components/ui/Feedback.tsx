import React from 'react';
import { AlertTriangle, ChevronLeft, ChevronRight, Inbox, RefreshCw } from 'lucide-react';
import { Button } from './Button';

export type BadgeVariant = 'neutral' | 'primary' | 'secondary' | 'info' | 'success' | 'warning' | 'error';

export const Badge: React.FC<{
  variant?: BadgeVariant;
  children: React.ReactNode;
}> = ({ variant = 'neutral', children }) => (
  <span className={`badge badge-${variant}`}>{children}</span>
);

export const Avatar: React.FC<{
  firstName: string;
  lastName: string;
  size?: number;
}> = ({ firstName, lastName, size = 36 }) => {
  const initials = `${firstName.charAt(0)}${lastName.charAt(0)}`.toUpperCase();
  return (
    <div
      className="avatar"
      style={{ width: size, height: size, fontSize: Math.max(11, Math.round(size * 0.36)) }}
      aria-label={`${firstName} ${lastName}`}
    >
      {initials}
    </div>
  );
};

export const ProgressIndicator: React.FC<{
  value: number;
  max?: number;
  color?: string;
}> = ({ value, max = 100, color = 'var(--accent-primary)' }) => {
  const pct = Math.min(100, Math.max(0, (value / max) * 100));
  return (
    <div className="progress-track" role="progressbar" aria-valuenow={value} aria-valuemin={0} aria-valuemax={max}>
      <div className="progress-fill" style={{ width: `${pct}%`, backgroundColor: color }} />
    </div>
  );
};

export const Tooltip: React.FC<{
  text: string;
  children: React.ReactNode;
}> = ({ text, children }) => (
  <span title={text} style={{ display: 'inline-flex', alignItems: 'center' }}>
    {children}
  </span>
);

export const LoadingState: React.FC<{ message?: string }> = ({
  message = 'Chargement des données...',
}) => (
  <div className="state-box" role="status" aria-live="polite">
    <div className="spinner" />
    <p style={{ color: 'var(--text-secondary)', fontSize: '0.9rem' }}>{message}</p>
  </div>
);

export const EmptyState: React.FC<{
  title: string;
  description?: string;
  action?: React.ReactNode;
  icon?: React.ReactNode;
}> = ({ title, description, action, icon }) => (
  <div className="state-box">
    <div className="state-icon">{icon ?? <Inbox size={22} />}</div>
    <h3 style={{ fontSize: '1.05rem', fontWeight: 600 }}>{title}</h3>
    {description && (
      <p style={{ color: 'var(--text-secondary)', fontSize: '0.88rem', maxWidth: 420 }}>
        {description}
      </p>
    )}
    {action && <div style={{ marginTop: '0.5rem' }}>{action}</div>}
  </div>
);

export const ErrorState: React.FC<{
  title?: string;
  message: string;
  onRetry?: () => void;
}> = ({ title = 'Impossible de charger les données', message, onRetry }) => (
  <div className="state-box" role="alert">
    <div className="state-icon" style={{ color: 'var(--status-error)', backgroundColor: 'var(--status-error-bg)' }}>
      <AlertTriangle size={22} />
    </div>
    <h3 style={{ fontSize: '1.05rem', fontWeight: 600 }}>{title}</h3>
    <p style={{ color: 'var(--text-secondary)', fontSize: '0.88rem', maxWidth: 440 }}>{message}</p>
    {onRetry && (
      <Button variant="secondary" size="sm" leftIcon={<RefreshCw size={14} />} onClick={onRetry}>
        Réessayer
      </Button>
    )}
  </div>
);

export const Pagination: React.FC<{
  page: number;
  pageSize: number;
  totalItems: number;
  onPageChange: (page: number) => void;
}> = ({ page, pageSize, totalItems, onPageChange }) => {
  const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
  if (totalItems === 0) return null;

  const start = (page - 1) * pageSize + 1;
  const end = Math.min(totalItems, page * pageSize);

  return (
    <div className="pagination">
      <span>
        Affichage de <strong>{start}</strong> à <strong>{end}</strong> sur <strong>{totalItems}</strong> éléments
      </span>
      <div className="pagination-controls">
        <Button
          variant="secondary"
          size="sm"
          disabled={page <= 1}
          onClick={() => onPageChange(page - 1)}
          aria-label="Page précédente"
        >
          <ChevronLeft size={15} />
        </Button>
        <span style={{ padding: '0 0.5rem', fontSize: '0.84rem' }}>
          Page {page} / {totalPages}
        </span>
        <Button
          variant="secondary"
          size="sm"
          disabled={page >= totalPages}
          onClick={() => onPageChange(page + 1)}
          aria-label="Page suivante"
        >
          <ChevronRight size={15} />
        </Button>
      </div>
    </div>
  );
};
