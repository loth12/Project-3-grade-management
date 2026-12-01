import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Award, FileText, GraduationCap, TrendingUp } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { classService } from '../../services/academicService';
import { gradeService, reportCardService, resultService } from '../../services/evaluationService';
import { parentService, studentService } from '../../services/peopleService';
import { Class, Grade, ReportCard, Result, Student } from '../../types/domain';
import { Select } from '../../components/ui/FormControls';
import { HorizontalBarChart } from '../../components/ui/Charts';
import { ChartCard, PageHeader, StatisticsCard } from '../../components/ui/DataDisplay';
import { Badge, EmptyState, ErrorState, LoadingState } from '../../components/ui/Feedback';

export const ParentDashboard: React.FC = () => {
  const { user } = useAuth();
  const parentId = user?.linkedEntityId ?? 'par-1';

  const [children, setChildren] = useState<Student[]>([]);
  const [selectedChildId, setSelectedChildId] = useState<string>('');
  const [classes, setClasses] = useState<Class[]>([]);
  const [result, setResult] = useState<Result | null>(null);
  const [grades, setGrades] = useState<Grade[]>([]);
  const [reportCards, setReportCards] = useState<ReportCard[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadChildren = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [parent, allStudents, allClasses] = await Promise.all([
        parentService.getParentById(parentId),
        studentService.getStudents(),
        classService.getClasses(),
      ]);
      const myChildren = allStudents.filter((s) => parent?.studentIds.includes(s.id));
      setChildren(myChildren);
      setClasses(allClasses);
      if (myChildren.length > 0 && !selectedChildId) {
        setSelectedChildId(myChildren[0].id);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [parentId, selectedChildId]);

  useEffect(() => {
    loadChildren();
  }, [loadChildren]);

  useEffect(() => {
    if (!selectedChildId) return;
    Promise.all([
      resultService.getResults({ studentId: selectedChildId, academicYearId: 'ay-2026', semesterId: 'sem-2026-1' }),
      gradeService.getGradesByStudent(selectedChildId),
      reportCardService.getReportCards({ studentId: selectedChildId }),
    ]).then(([res, grds, rcs]) => {
      setResult(res[0] ?? null);
      setGrades(grds);
      setReportCards(rcs);
    });
  }, [selectedChildId]);

  if (isLoading) return <LoadingState />;
  if (error) return <ErrorState message={error} onRetry={loadChildren} />;
  if (children.length === 0) {
    return (
      <EmptyState
        title="Aucun élève rattaché"
        description="Veuillez contacter l’administration pour associer vos enfants à votre compte parent."
      />
    );
  }

  const activeChild = children.find((c) => c.id === selectedChildId) ?? children[0];
  const currentEnrollment = activeChild.enrollments.find((e) => e.academicYearId === 'ay-2026');
  const currentClass = classes.find((c) => c.id === currentEnrollment?.classId);

  return (
    <div>
      <PageHeader
        title="Espace Parent"
        subtitle="Suivi académique de vos enfants — Année scolaire 2026–2027"
        actions={
          <div style={{ minWidth: 250 }}>
            <Select
              aria-label="Sélectionner un enfant"
              value={activeChild.id}
              onChange={(e) => setSelectedChildId(e.target.value)}
              options={children.map((c) => ({
                value: c.id,
                label: `${c.firstName} ${c.lastName} (${c.matricule})`,
              }))}
            />
          </div>
        }
      />

      <div className="grid-stats">
        <StatisticsCard
          label="Classe actuelle"
          value={currentClass?.name ?? '—'}
          icon={<GraduationCap size={20} />}
          trend={currentClass?.level}
        />
        <StatisticsCard
          label="Moyenne générale"
          value={result ? `${result.generalAverage.toFixed(2)}/20` : '—'}
          icon={<TrendingUp size={20} />}
          accentColor="var(--color-primary-text)"
          accentBg="var(--color-primary-soft)"
        />
        <StatisticsCard
          label="Classement"
          value={result?.rankingEnabled && result.rank ? `${result.rank}e / ${result.totalStudents}` : '—'}
          icon={<Award size={20} />}
          accentColor="var(--color-accent-text)"
          accentBg="var(--color-accent-soft)"
        />
        <StatisticsCard
          label="Bulletins disponibles"
          value={reportCards.length}
          icon={<FileText size={20} />}
          accentColor="var(--color-secondary-text)"
          accentBg="var(--color-secondary-soft)"
        />
      </div>

      {result ? (
        <div className="grid-main-aside">
          <ChartCard
            title={`Résultats de ${activeChild.firstName} — Semestre 1`}
            subtitle="Moyennes par matière"
            action={
              <Link to="/parent/report-cards" className="btn btn-primary btn-sm">
                Consulter le bulletin
              </Link>
            }
          >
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
              <h3 className="card-title">Appréciation générale</h3>
              <Badge variant={result.deliberationDecision === 'ADMITTED' ? 'success' : 'warning'}>
                {result.deliberationDecision === 'ADMITTED' ? 'Admis(e)' : 'En attente'}
              </Badge>
            </div>
            <p style={{ color: 'var(--text-secondary)', fontSize: '0.92rem', lineHeight: 1.6 }}>
              {result.generalAppreciation}
            </p>
            <div style={{ marginTop: '1.25rem', fontSize: '0.84rem', color: 'var(--text-muted)' }}>
              {grades.length} note(s) enregistrée(s) ce semestre.
            </div>
          </div>
        </div>
      ) : (
        <EmptyState
          title="Aucun résultat publié"
          description={`Les résultats de ${activeChild.firstName} pour ce semestre ne sont pas encore disponibles.`}
        />
      )}
    </div>
  );
};
