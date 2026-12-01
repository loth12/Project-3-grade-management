import React, { useCallback, useEffect, useState } from 'react';
import { Award, BarChart3, TrendingDown, TrendingUp } from 'lucide-react';
import { statisticsService } from '../../services/evaluationService';
import { StatisticsOverview } from '../../types/domain';
import { HorizontalBarChart, TrendLineChart } from '../../components/ui/Charts';
import { ChartCard, PageHeader, StatisticsCard } from '../../components/ui/DataDisplay';
import { ErrorState, LoadingState } from '../../components/ui/Feedback';

export const StatisticsPage: React.FC = () => {
  const [stats, setStats] = useState<StatisticsOverview | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const data = await statisticsService.getStatisticsOverview();
      setStats(data);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  if (isLoading) return <LoadingState message="Chargement des statistiques..." />;
  if (error || !stats) return <ErrorState message={error ?? 'Indisponible'} onRetry={loadData} />;

  return (
    <div>
      <PageHeader
        title="Statistiques & Indicateurs académiques"
        subtitle="Analyse consolidée des moyennes, taux de réussite et tendances inter-semestres"
      />

      <div className="grid-stats">
        <StatisticsCard
          label="Moyenne de l’établissement"
          value={`${stats.schoolAverage.toFixed(2)}/20`}
          icon={<BarChart3 size={20} />}
        />
        <StatisticsCard
          label="Taux de réussite"
          value={`${stats.passRate}%`}
          icon={<TrendingUp size={20} />}
          accentColor="var(--color-primary-text)"
          accentBg="var(--color-primary-soft)"
        />
        <StatisticsCard
          label="Taux d’échec"
          value={`${stats.failureRate}%`}
          icon={<TrendingDown size={20} />}
          accentColor="var(--color-secondary-text)"
          accentBg="var(--color-secondary-soft)"
        />
        <StatisticsCard
          label="Meilleure classe"
          value={stats.classAverages[2]?.className ?? '1ère S1'}
          icon={<Award size={20} />}
          accentColor="var(--color-accent-text)"
          accentBg="var(--color-accent-soft)"
          trend={`${stats.classAverages[2]?.average ?? 14.35}/20 de moyenne`}
        />
      </div>

      <div className="grid-2" style={{ marginBottom: '1.5rem' }}>
        <ChartCard title="Moyennes par classe" subtitle="Année scolaire 2026–2027">
          <HorizontalBarChart
            data={stats.classAverages.map((c) => ({
              label: c.className,
              value: c.average,
              maxValue: 20,
              secondaryLabel: `${c.passRate}% réussite`,
            }))}
          />
        </ChartCard>

        <ChartCard title="Moyennes par matière" subtitle="Toutes classes confondues">
          <HorizontalBarChart
            barColor="var(--color-accent)"
            data={stats.subjectAverages.map((s) => ({
              label: s.subjectName,
              value: s.average,
              maxValue: 20,
            }))}
          />
        </ChartCard>
      </div>

      <div className="grid-2">
        <ChartCard title="Distribution des notes" subtitle="Répartition des élèves par tranche">
          <HorizontalBarChart
            unit=" élèves"
            barColor="var(--color-primary)"
            data={stats.gradeDistribution.map((g) => ({
              label: `${g.range} / 20`,
              value: g.count,
              maxValue: 35,
            }))}
          />
        </ChartCard>

        <ChartCard title="Évolution des performances" subtitle="Moyenne générale sur les 5 derniers semestres">
          <TrendLineChart
            data={stats.performanceTrend.map((p) => ({
              label: p.period,
              value: p.average,
            }))}
            minY={10}
            maxY={16}
          />
        </ChartCard>
      </div>
    </div>
  );
};
