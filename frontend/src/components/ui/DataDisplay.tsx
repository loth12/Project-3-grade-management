import React from 'react';
import { Link } from 'react-router-dom';
import { ChevronRight } from 'lucide-react';
import { EmptyState, ErrorState, LoadingState } from './Feedback';

export interface BreadcrumbItem {
  label: string;
  to?: string;
}

export const PageHeader: React.FC<{
  title: string;
  subtitle?: string;
  breadcrumbs?: BreadcrumbItem[];
  actions?: React.ReactNode;
}> = ({ title, subtitle, breadcrumbs, actions }) => (
  <div className="page-header">
    <div>
      {breadcrumbs && breadcrumbs.length > 0 && (
        <nav className="breadcrumbs" aria-label="Fil d'Ariane">
          {breadcrumbs.map((bc, idx) => (
            <React.Fragment key={bc.label}>
              {idx > 0 && <ChevronRight size={13} />}
              {bc.to ? <Link to={bc.to}>{bc.label}</Link> : <span>{bc.label}</span>}
            </React.Fragment>
          ))}
        </nav>
      )}
      <h1 className="page-header-title">{title}</h1>
      {subtitle && <p className="page-header-subtitle">{subtitle}</p>}
    </div>
    {actions && <div className="page-header-actions">{actions}</div>}
  </div>
);

export const StatisticsCard: React.FC<{
  label: string;
  value: string | number;
  icon: React.ReactNode;
  trend?: string;
  accentColor?: string;
  accentBg?: string;
}> = ({
  label,
  value,
  icon,
  trend,
  accentColor = 'var(--color-primary-text)',
  accentBg = 'var(--color-primary-soft)',
}) => (
  <div className="stat-card">
    <div className="stat-card-top">
      <span className="stat-card-label">{label}</span>
      <div className="stat-card-icon" style={{ color: accentColor, backgroundColor: accentBg }}>
        {icon}
      </div>
    </div>
    <div className="stat-card-value">{value}</div>
    {trend && <div className="stat-card-trend">{trend}</div>}
  </div>
);

export const ChartCard: React.FC<{
  title: string;
  subtitle?: string;
  action?: React.ReactNode;
  children: React.ReactNode;
}> = ({ title, subtitle, action, children }) => (
  <div className="card">
    <div className="card-header">
      <div>
        <h3 className="card-title">{title}</h3>
        {subtitle && <p className="card-subtitle">{subtitle}</p>}
      </div>
      {action}
    </div>
    <div>{children}</div>
  </div>
);

export interface Column<T> {
  key: string;
  header: string;
  render: (row: T) => React.ReactNode;
  width?: string;
}

export function DataTable<T>({
  columns,
  data,
  keyExtractor,
  isLoading = false,
  error,
  onRetry,
  emptyTitle = 'Aucune donnée disponible',
  emptyDescription,
  onRowClick,
}: {
  columns: Column<T>[];
  data: T[];
  keyExtractor: (row: T) => string;
  isLoading?: boolean;
  error?: string | null;
  onRetry?: () => void;
  emptyTitle?: string;
  emptyDescription?: string;
  onRowClick?: (row: T) => void;
}) {
  if (isLoading) return <LoadingState />;
  if (error) return <ErrorState message={error} onRetry={onRetry} />;
  if (data.length === 0) {
    return <EmptyState title={emptyTitle} description={emptyDescription} />;
  }

  return (
    <div className="table-container">
      <table className="data-table">
        <thead>
          <tr>
            {columns.map((col) => (
              <th key={col.key} style={col.width ? { width: col.width } : undefined}>
                {col.header}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {data.map((row) => (
            <tr
              key={keyExtractor(row)}
              onClick={onRowClick ? () => onRowClick(row) : undefined}
              style={onRowClick ? { cursor: 'pointer' } : undefined}
            >
              {columns.map((col) => (
                <td key={col.key}>{col.render(row)}</td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
