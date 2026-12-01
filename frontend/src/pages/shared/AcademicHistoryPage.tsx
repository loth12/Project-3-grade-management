import React, { useCallback, useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { FileText, History } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { academicYearService, classService } from '../../services/academicService';
import { resultService } from '../../services/evaluationService';
import { parentService, studentService } from '../../services/peopleService';
import { AcademicYear, Class, Result, Student } from '../../types/domain';
import { PageHeader } from '../../components/ui/DataDisplay';
import { Badge, EmptyState, ErrorState, LoadingState } from '../../components/ui/Feedback';
import { Select } from '../../components/ui/FormControls';

export const AcademicHistoryPage: React.FC = () => {
  const { user } = useAuth();
  const [searchParams, setSearchParams] = useSearchParams();
  const isParent = user?.role === 'PARENT';

  const [students, setStudents] = useState<Student[]>([]);
  const [selectedStudentId, setSelectedStudentId] = useState(searchParams.get('child') ?? '');
  const [years, setYears] = useState<AcademicYear[]>([]);
  const [classes, setClasses] = useState<Class[]>([]);
  const [results, setResults] = useState<Result[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [allStus, allYrs, allCls] = await Promise.all([
        studentService.getStudents(),
        academicYearService.getAcademicYears(),
        classService.getClasses(),
      ]);

      let targetStudents: Student[] = [];
      if (isParent) {
        const parent = await parentService.getParentById(user?.linkedEntityId ?? 'par-1');
        const allowedIds = parent?.studentIds ?? [];
        const requestedChild = searchParams.get('child');
        if (requestedChild && !allowedIds.includes(requestedChild)) {
          throw new Error('Accès refusé : cet élève n’est pas rattaché à votre compte parent.');
        }
        targetStudents = allStus.filter((s) => allowedIds.includes(s.id));
      } else {
        targetStudents = allStus.filter((s) => s.id === (user?.linkedEntityId ?? 'stu-1'));
      }

      setStudents(targetStudents);
      setYears(allYrs);
      setClasses(allCls);

      const activeId = selectedStudentId || targetStudents[0]?.id || '';
      if (!selectedStudentId && activeId) setSelectedStudentId(activeId);

      if (activeId) {
        const res = await resultService.getResults({ studentId: activeId });
        setResults(res);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [isParent, user, selectedStudentId]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  if (isLoading) return <LoadingState />;
  if (error) return <ErrorState message={error} onRetry={loadData} />;

  const activeStudent = students.find((s) => s.id === selectedStudentId) ?? students[0];

  return (
    <div>
      <PageHeader
        title={isParent ? 'Parcours & Historique scolaire' : 'Mon historique scolaire'}
        subtitle="Consultez le parcours par année académique sans perte des données antérieures"
        actions={
          isParent && students.length > 0 && (
            <div style={{ minWidth: 230 }}>
              <Select
                value={selectedStudentId}
                onChange={(e) => {
                  setSelectedStudentId(e.target.value);
                  setSearchParams({ child: e.target.value });
                }}
                options={students.map((s) => ({
                  value: s.id,
                  label: `${s.firstName} ${s.lastName}`,
                }))}
              />
            </div>
          )
        }
      />

      {!activeStudent || activeStudent.enrollments.length === 0 ? (
        <EmptyState title="Aucun historique disponible" />
      ) : (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
          {activeStudent.enrollments
            .slice()
            .reverse()
            .map((enr) => {
              const year = years.find((y) => y.id === enr.academicYearId);
              const cls = classes.find((c) => c.id === enr.classId);
              const yearResults = results.filter((r) => r.academicYearId === enr.academicYearId);

              return (
                <div key={`${enr.academicYearId}-${enr.classId}`} className="card">
                  <div className="card-header">
                    <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem' }}>
                      <div className="stat-card-icon" style={{ backgroundColor: 'var(--accent-primary-soft)', color: 'var(--accent-primary)' }}>
                        <History size={18} />
                      </div>
                      <div>
                        <h3 className="card-title">
                          Année scolaire {year?.label ?? enr.academicYearId} — {cls?.name ?? enr.classId}
                        </h3>
                        <p className="card-subtitle">{cls?.level} · {cls?.room}</p>
                      </div>
                    </div>
                    <Badge variant={enr.status === 'ENROLLED' ? 'primary' : 'success'}>
                      {enr.status === 'ENROLLED' ? 'Année en cours' : 'Année validée'}
                    </Badge>
                  </div>

                  {yearResults.length > 0 ? (
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
                      {yearResults.map((r) => (
                        <div
                          key={r.id}
                          style={{
                            padding: '0.85rem 1rem',
                            borderRadius: 'var(--radius-md)',
                            backgroundColor: 'var(--bg-subtle)',
                            display: 'flex',
                            justifyContent: 'space-between',
                            alignItems: 'center',
                            flexWrap: 'wrap',
                            gap: '1rem',
                          }}
                        >
                          <div>
                            <div style={{ fontWeight: 600 }}>
                              Moyenne générale : {r.generalAverage.toFixed(2)}/20
                              {r.rankingEnabled && r.rank ? ` · Rang ${r.rank}e / ${r.totalStudents}` : ''}
                            </div>
                            <div style={{ fontSize: '0.84rem', color: 'var(--text-secondary)', marginTop: 2 }}>
                              {r.generalAppreciation}
                            </div>
                          </div>
                          <Link
                            to={isParent ? '/parent/report-cards' : '/student/report-cards'}
                            className="btn btn-secondary btn-sm"
                          >
                            <FileText size={14} />
                            Voir le bulletin
                          </Link>
                        </div>
                      ))}
                    </div>
                  ) : (
                    <p style={{ fontSize: '0.86rem', color: 'var(--text-muted)' }}>
                      Aucun résultat archivé pour cette période.
                    </p>
                  )}
                </div>
              );
            })}
        </div>
      )}
    </div>
  );
};
