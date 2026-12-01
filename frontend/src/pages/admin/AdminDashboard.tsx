import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Award,
  CheckSquare,
  ClipboardList,
  GraduationCap,
  Layers,
  Plus,
  UserCheck,
} from 'lucide-react';
import { statisticsService } from '../../services/evaluationService';
import { AdminDashboardStats } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { HorizontalBarChart } from '../../components/ui/Charts';
import { ChartCard, PageHeader, StatisticsCard } from '../../components/ui/DataDisplay';
import { Badge, ErrorState, LoadingState } from '../../components/ui/Feedback';

export const AdminDashboard: React.FC = () => {
  const [stats, setStats] = useState<AdminDashboardStats | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const data = await statisticsService.getAdminDashboardStats();
      setStats(data);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur lors du chargement.');
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  if (isLoading) return <LoadingState message="Chargement du tableau de bord..." />;
  if (error || !stats) return <ErrorState message={error ?? 'Données indisponibles'} onRetry={loadData} />;

  return (
    <div>
      <PageHeader
        title="Tableau de bord — Direction"
        subtitle="Vue d’ensemble de l’établissement pour l’année scolaire 2026–2027"
        actions={
          <>
            <Link to="/admin/students" className="btn btn-secondary">
              <Plus size={16} />
              Nouvel élève
            </Link>
            <Link to="/admin/grades" className="btn btn-primary">
              <CheckSquare size={16} />
              Valider les notes ({stats.pendingValidationsCount})
            </Link>
          </>
        }
      />

      <div className="grid-stats">
        <StatisticsCard
          label="Total Élèves"
          value={stats.totalStudents}
          icon={<GraduationCap size={20} />}
          trend="Inscrits sur l’année en cours"
        />
        <StatisticsCard
          label="Total Enseignants"
          value={stats.totalTeachers}
          icon={<UserCheck size={20} />}
          accentColor="var(--color-accent-text)"
          accentBg="var(--color-accent-soft)"
          trend="Équipe pédagogique active"
        />
        <StatisticsCard
          label="Classes actives"
          value={stats.totalClasses}
          icon={<Layers size={20} />}
          accentColor="var(--color-primary-text)"
          accentBg="var(--color-primary-soft)"
          trend="Toutes séries confondues"
        />
        <StatisticsCard
          label="Taux de réussite global"
          value={`${stats.overallPassRate}%`}
          icon={<Award size={20} />}
          accentColor="var(--color-secondary-text)"
          accentBg="var(--color-secondary-soft)"
          trend="Calculé sur les résultats validés"
        />
      </div>

      <div className="grid-main-aside">
        <ChartCard
          title="Performance académique par classe"
          subtitle="Moyenne générale (/20) et taux de réussite — Semestre 1"
          action={
            <Link to="/admin/statistics" className="btn btn-ghost btn-sm">
              Statistiques détaillées
            </Link>
          }
        >
          <HorizontalBarChart
            data={stats.performanceByClass.map((c) => ({
              label: c.className,
              value: c.average,
              maxValue: 20,
              secondaryLabel: `${c.passRate}% réussite`,
            }))}
          />
        </ChartCard>

        <div style={{ display: 'flex', flexDirection: 'column', gap: '1.25rem' }}>
          <div className="card">
            <div className="card-header">
              <h3 className="card-title">Actions rapides</h3>
            </div>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '0.6rem' }}>
              <Link to="/admin/grades" className="btn btn-secondary" style={{ justifyContent: 'space-between' }}>
                <span>Notes en attente de validation</span>
                <Badge variant="warning">{stats.pendingValidationsCount}</Badge>
              </Link>
              <Link to="/admin/assessments" className="btn btn-secondary" style={{ justifyContent: 'space-between' }}>
                <span>Évaluations en préparation</span>
                <Badge variant="neutral">{stats.upcomingAssessmentsCount}</Badge>
              </Link>
              <Link to="/admin/deliberations" className="btn btn-secondary" style={{ justifyContent: 'space-between' }}>
                <span>Conseils de classe & Délibérations</span>
                <ClipboardList size={15} />
              </Link>
              <Link to="/admin/report-cards" className="btn btn-secondary" style={{ justifyContent: 'space-between' }}>
                <span>Édition des bulletins</span>
                <Button variant="ghost" size="sm" type="button" style={{ padding: 0 }}>
                  Ouvrir
                </Button>
              </Link>
            </div>
          </div>

          <div className="card">
            <div className="card-header">
              <h3 className="card-title">Activités récentes</h3>
            </div>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '0.85rem' }}>
              {stats.recentActivities.map((act) => (
                <div
                  key={act.id}
                  style={{
                    paddingBottom: '0.75rem',
                    borderBottom: '1px solid var(--border-subtle)',
                    display: 'flex',
                    flexDirection: 'column',
                    gap: 4,
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8 }}>
                    <Badge variant="primary">{act.category}</Badge>
                    <span style={{ fontSize: '0.75rem', color: 'var(--text-muted)' }}>{act.timestamp}</span>
                  </div>
                  <span style={{ fontSize: '0.86rem', color: 'var(--text-primary)' }}>{act.label}</span>
                </div>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};
