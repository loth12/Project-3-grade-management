import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Award, BookOpen, CheckCircle2, FileText, TrendingUp } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { classService } from '../../services/academicService';
import { assessmentService, gradeService, reportCardService, resultService } from '../../services/evaluationService';
import { studentService } from '../../services/peopleService';
import { Grade, ReportCard, Result } from '../../types/domain';
import { HorizontalBarChart } from '../../components/ui/Charts';
import { ChartCard, PageHeader, StatisticsCard } from '../../components/ui/DataDisplay';
import { Badge, EmptyState, ErrorState, LoadingState } from '../../components/ui/Feedback';

export const StudentDashboard: React.FC = () => {
  const { user } = useAuth();
  const studentId = user?.linkedEntityId ?? 'stu-1';

  const [className, setClassName] = useState('');
  const [result, setResult] = useState<Result | null>(null);
  const [grades, setGrades] = useState<Grade[]>([]);
  const [reportCards, setReportCards] = useState<ReportCard[]>([]);
  const [assessmentTitles, setAssessmentTitles] = useState<Record<string, string>>({});
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [student, results, myGrades, myReports, assessments, classes] = await Promise.all([
        studentService.getStudentById(studentId),
        resultService.getResults({ studentId, academicYearId: 'ay-2026', semesterId: 'sem-2026-1' }),
        gradeService.getGradesByStudent(studentId),
        reportCardService.getReportCards({ studentId }),
        assessmentService.getAssessments({ academicYearId: 'ay-2026' }),
        classService.getClasses('ay-2026'),
      ]);

      const currentEnrollment = student?.enrollments.find((e) => e.academicYearId === 'ay-2026');
      const cls = classes.find((c) => c.id === currentEnrollment?.classId);
      setClassName(cls?.name ?? '—');
      setResult(results[0] ?? null);
      setGrades(myGrades);
      setReportCards(myReports);

      const map: Record<string, string> = {};
      assessments.forEach((a) => {
        map[a.id] = a.title;
      });
      setAssessmentTitles(map);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [studentId]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  if (isLoading) return <LoadingState />;
  if (error) return <ErrorState message={error} onRetry={loadData} />;

  return (
    <div>
      <PageHeader
        title={`Bienvenue, ${user?.firstName} ${user?.lastName}`}
        subtitle={`Classe actuelle : ${className} · Année scolaire 2026–2027 · Semestre 1`}
        actions={
          <Link to="/student/report-cards" className="btn btn-primary">
            <FileText size={16} />
            Mes bulletins ({reportCards.length})
          </Link>
        }
      />

      {!result ? (
        <EmptyState
          title="Aucun résultat publié pour ce semestre"
          description="Vos moyennes apparaîtront ici dès que l’administration aura validé les évaluations."
        />
      ) : (
        <>
          <div className="grid-stats">
            <StatisticsCard
              label="Moyenne générale"
              value={`${result.generalAverage.toFixed(2)}/20`}
              icon={<TrendingUp size={20} />}
              trend="Calculée par l’établissement"
            />
            <StatisticsCard
              label="Classement"
              value={result.rankingEnabled && result.rank ? `${result.rank}e / ${result.totalStudents}` : 'Masqué'}
              icon={<Award size={20} />}
              accentColor="var(--color-accent-text)"
              accentBg="var(--color-accent-soft)"
            />
            <StatisticsCard
              label="Matières évaluées"
              value={result.subjectResults.length}
              icon={<BookOpen size={20} />}
              accentColor="var(--color-primary-text)"
              accentBg="var(--color-primary-soft)"
            />
            <StatisticsCard
              label="Évaluations notées"
              value={grades.length}
              icon={<CheckCircle2 size={20} />}
              accentColor="var(--color-secondary-text)"
              accentBg="var(--color-secondary-soft)"
            />
          </div>

          <div className="grid-main-aside">
            <ChartCard title="Moyennes par matière" subtitle="Comparaison avec les coefficients">
              <HorizontalBarChart
                data={result.subjectResults.map((s) => ({
                  label: s.subjectName,
                  value: s.average,
                  maxValue: 20,
                  secondaryLabel: `Coeff. ${s.coefficient}`,
                }))}
              />
            </ChartCard>

            <div className="card">
              <div className="card-header">
                <h3 className="card-title">Dernières notes</h3>
                <Link to="/student/grades" className="btn btn-ghost btn-sm">
                  Tout voir
                </Link>
              </div>
              <div style={{ display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
                {grades.slice(0, 5).map((g) => (
                  <div
                    key={g.id}
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'center',
                      padding: '0.65rem 0.85rem',
                      borderRadius: 'var(--radius-md)',
                      backgroundColor: 'var(--bg-subtle)',
                    }}
                  >
                    <div style={{ fontSize: '0.85rem', fontWeight: 500 }}>
                      {assessmentTitles[g.assessmentId] ?? 'Évaluation'}
                    </div>
                    {g.isAbsent ? (
                      <Badge variant="error">Absent</Badge>
                    ) : (
                      <Badge variant="primary">{g.score}/20</Badge>
                    )}
                  </div>
                ))}
              </div>
            </div>
          </div>
        </>
      )}
    </div>
  );
};
