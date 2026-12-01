import React, { useCallback, useEffect, useState } from 'react';
import { useAuth } from '../../contexts/AuthContext';
import { useToast } from '../../contexts/ToastContext';
import { academicYearService, classService } from '../../services/academicService';
import { resultService } from '../../services/evaluationService';
import { parentService, studentService } from '../../services/peopleService';
import {
  AcademicYear,
  Class,
  Deliberation,
  DeliberationDecision,
  Result,
  Student,
} from '../../types/domain';
import { Column, DataTable, PageHeader } from '../../components/ui/DataDisplay';
import { Badge, EmptyState, ErrorState, LoadingState } from '../../components/ui/Feedback';
import { Select } from '../../components/ui/FormControls';

export const ResultsPage: React.FC<{
  mode?: 'results' | 'deliberations';
}> = ({ mode = 'results' }) => {
  const { user } = useAuth();
  const { showToast } = useToast();

  const isAdmin = user?.role === 'ADMIN';
  const isParent = user?.role === 'PARENT';
  const isStudent = user?.role === 'STUDENT';

  const [years, setYears] = useState<AcademicYear[]>([]);
  const [classes, setClasses] = useState<Class[]>([]);
  const [students, setStudents] = useState<Student[]>([]);
  const [results, setResults] = useState<Result[]>([]);
  const [deliberation, setDeliberation] = useState<Deliberation | null>(null);

  const [selectedYearId, setSelectedYearId] = useState('ay-2026');
  const [selectedClassId, setSelectedClassId] = useState('cls-2a');
  const [selectedChildId, setSelectedChildId] = useState('');
  const [children, setChildren] = useState<Student[]>([]);

  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [allYears, allClasses, allStudents] = await Promise.all([
        academicYearService.getAcademicYears(),
        classService.getClasses(),
        studentService.getStudents(),
      ]);
      setYears(allYears);
      setClasses(allClasses);
      setStudents(allStudents);

      if (isParent) {
        const parent = await parentService.getParentById(user?.linkedEntityId ?? 'par-1');
        const myKids = allStudents.filter((s) => parent?.studentIds.includes(s.id));
        setChildren(myKids);
        const activeId = selectedChildId || myKids[0]?.id || '';
        if (!selectedChildId && activeId) setSelectedChildId(activeId);
        const res = await resultService.getResults({
          studentId: activeId,
          academicYearId: selectedYearId,
        });
        setResults(res);
      } else if (isStudent) {
        const res = await resultService.getResults({
          studentId: user?.linkedEntityId ?? 'stu-1',
          academicYearId: selectedYearId,
        });
        setResults(res);
      } else {
        const [res, delibs] = await Promise.all([
          resultService.getResults({
            academicYearId: selectedYearId,
            classId: selectedClassId || undefined,
          }),
          resultService.getDeliberations({
            academicYearId: selectedYearId,
            classId: selectedClassId || undefined,
          }),
        ]);
        setResults(res);
        setDeliberation(delibs[0] ?? null);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [isParent, isStudent, user, selectedYearId, selectedClassId, selectedChildId]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const handleDecisionChange = async (studentId: string, decision: DeliberationDecision) => {
    if (!deliberation) return;
    const updated = await resultService.updateDeliberationDecision(deliberation.id, studentId, decision);
    setDeliberation({ ...updated });
    showToast('Décision du conseil mise à jour', 'success');
    loadData();
  };

  if (isLoading) return <LoadingState />;
  if (error) return <ErrorState message={error} onRetry={loadData} />;

  const decisionBadge = (d: DeliberationDecision) => {
    switch (d) {
      case 'ADMITTED':
        return <Badge variant="success">Admis(e)</Badge>;
      case 'FAILED':
        return <Badge variant="error">Ajourné(e)</Badge>;
      case 'PENDING':
        return <Badge variant="warning">En attente</Badge>;
      default:
        return <Badge variant="neutral">Autre</Badge>;
    }
  };

  const resultColumns: Column<Result>[] = [
    {
      key: 'student',
      header: 'Élève',
      render: (r) => {
        const stu = students.find((s) => s.id === r.studentId);
        return stu ? <strong>{stu.firstName} {stu.lastName}</strong> : r.studentId;
      },
    },
    {
      key: 'class',
      header: 'Classe',
      render: (r) => classes.find((c) => c.id === r.classId)?.name ?? r.classId,
    },
    {
      key: 'average',
      header: 'Moyenne générale',
      render: (r) => <Badge variant="primary">{r.generalAverage.toFixed(2)} / 20</Badge>,
    },
    {
      key: 'rank',
      header: 'Rang',
      render: (r) => (r.rankingEnabled && r.rank ? `${r.rank}e / ${r.totalStudents}` : '—'),
    },
    {
      key: 'pass',
      header: 'Statut',
      render: (r) => (
        <Badge variant={r.passStatus === 'PASS' ? 'success' : r.passStatus === 'FAIL' ? 'error' : 'warning'}>
          {r.passStatus === 'PASS' ? 'Réussite' : r.passStatus === 'FAIL' ? 'Insuffisant' : 'En cours'}
        </Badge>
      ),
    },
    {
      key: 'decision',
      header: 'Décision',
      render: (r) => decisionBadge(r.deliberationDecision),
    },
  ];

  const yearClasses = classes.filter((c) => c.academicYearId === selectedYearId);

  return (
    <div>
      <PageHeader
        title={mode === 'deliberations' ? 'Délibérations & Conseils de classe' : 'Résultats académiques'}
        subtitle="Valeurs officielles calculées et validées par l’établissement"
      />

      <div className="toolbar-row">
        <div className="filter-group">
          <div style={{ minWidth: 180 }}>
            <Select
              label="Année scolaire"
              value={selectedYearId}
              onChange={(e) => setSelectedYearId(e.target.value)}
              options={years.map((y) => ({ value: y.id, label: y.label }))}
            />
          </div>

          {!isStudent && !isParent && (
            <div style={{ minWidth: 200 }}>
              <Select
                label="Classe"
                value={selectedClassId}
                onChange={(e) => setSelectedClassId(e.target.value)}
                options={[
                  { value: '', label: 'Toutes les classes' },
                  ...yearClasses.map((c) => ({ value: c.id, label: c.name })),
                ]}
              />
            </div>
          )}

          {isParent && children.length > 0 && (
            <div style={{ minWidth: 230 }}>
              <Select
                label="Enfant"
                value={selectedChildId}
                onChange={(e) => setSelectedChildId(e.target.value)}
                options={children.map((c) => ({ value: c.id, label: `${c.firstName} ${c.lastName}` }))}
              />
            </div>
          )}
        </div>
      </div>

      {mode === 'deliberations' && isAdmin ? (
        !deliberation ? (
          <EmptyState
            title="Aucune délibération ouverte"
            description="Sélectionnez une classe disposant d’un conseil de classe configuré."
          />
        ) : (
          <div className="card">
            <div className="card-header">
              <div>
                <h3 className="card-title">{deliberation.notes}</h3>
                <p className="card-subtitle">
                  Présidence : {deliberation.presidentName} · Date : {deliberation.date}
                </p>
              </div>
              <Badge variant={deliberation.status === 'OPEN' ? 'primary' : 'success'}>
                {deliberation.status === 'OPEN' ? 'Session ouverte' : 'Clôturée'}
              </Badge>
            </div>
            <div className="table-container">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Élève</th>
                    <th>Moyenne</th>
                    <th>Rang</th>
                    <th>Mention</th>
                    <th>Décision du conseil</th>
                  </tr>
                </thead>
                <tbody>
                  {deliberation.studentDecisions.map((sd) => {
                    const stu = students.find((s) => s.id === sd.studentId);
                    return (
                      <tr key={sd.studentId}>
                        <td><strong>{stu ? `${stu.firstName} ${stu.lastName}` : sd.studentId}</strong></td>
                        <td><Badge variant="primary">{sd.generalAverage.toFixed(2)}/20</Badge></td>
                        <td>{sd.rank ? `${sd.rank}e` : '—'}</td>
                        <td>{sd.mention}</td>
                        <td style={{ width: 200 }}>
                          <Select
                            value={sd.decision}
                            onChange={(e) =>
                              handleDecisionChange(sd.studentId, e.target.value as DeliberationDecision)
                            }
                            options={[
                              { value: 'ADMITTED', label: 'Admis(e)' },
                              { value: 'FAILED', label: 'Ajourné(e)' },
                              { value: 'PENDING', label: 'En attente' },
                              { value: 'OTHER', label: 'Autre' },
                            ]}
                          />
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          </div>
        )
      ) : (
        <>
          <DataTable
            columns={resultColumns}
            data={results}
            keyExtractor={(r) => r.id}
            emptyTitle="Aucun résultat publié"
            emptyDescription="Aucun résultat n’est disponible pour la période sélectionnée."
          />

          {(isStudent || isParent) && results[0] && (
            <div className="card" style={{ marginTop: '1.5rem' }}>
              <div className="card-header">
                <h3 className="card-title">Détail par matière</h3>
              </div>
              <div className="table-container">
                <table className="data-table">
                  <thead>
                    <tr>
                      <th>Matière</th>
                      <th>Coeff.</th>
                      <th>Moyenne élève</th>
                      <th>Moyenne classe</th>
                      <th>Appréciation</th>
                    </tr>
                  </thead>
                  <tbody>
                    {results[0].subjectResults.map((sr) => (
                      <tr key={sr.subjectId}>
                        <td><strong>{sr.subjectName}</strong></td>
                        <td>{sr.coefficient}</td>
                        <td><Badge variant="primary">{sr.average.toFixed(2)}/20</Badge></td>
                        <td>{sr.classAverage ? `${sr.classAverage.toFixed(2)}/20` : '—'}</td>
                        <td style={{ color: 'var(--text-secondary)' }}>{sr.teacherAppreciation}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}
        </>
      )}
    </div>
  );
};
