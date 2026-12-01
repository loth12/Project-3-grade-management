import React, { useCallback, useEffect, useState } from 'react';
import { Download, Printer } from 'lucide-react';
import { useSearchParams } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { useToast } from '../../contexts/ToastContext';
import { academicYearService, classService } from '../../services/academicService';
import { reportCardService, resultService } from '../../services/evaluationService';
import { parentService, studentService } from '../../services/peopleService';
import { AcademicYear, Class, ReportCard, Result, Semester, Student } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { PageHeader } from '../../components/ui/DataDisplay';
import { Badge, EmptyState, ErrorState, LoadingState } from '../../components/ui/Feedback';
import { Select } from '../../components/ui/FormControls';

export const ReportCardsPage: React.FC = () => {
  const { user } = useAuth();
  const { showToast } = useToast();
  const [searchParams, setSearchParams] = useSearchParams();
  const isParent = user?.role === 'PARENT';

  const [reportCards, setReportCards] = useState<ReportCard[]>([]);
  const [children, setChildren] = useState<Student[]>([]);
  const [selectedChildId, setSelectedChildId] = useState(searchParams.get('child') ?? '');
  const [selectedReportId, setSelectedReportId] = useState('');
  const [students, setStudents] = useState<Student[]>([]);
  const [classes, setClasses] = useState<Class[]>([]);
  const [years, setYears] = useState<AcademicYear[]>([]);
  const [semesters, setSemesters] = useState<Semester[]>([]);
  const [results, setResults] = useState<Result[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [allRcs, allStus, allCls, allYrs, allSems, allRes] = await Promise.all([
        reportCardService.getReportCards(),
        studentService.getStudents(),
        classService.getClasses(),
        academicYearService.getAcademicYears(),
        academicYearService.getSemesters(),
        resultService.getResults(),
      ]);

      let visibleRcs = allRcs;
      if (user?.role === 'STUDENT') {
        visibleRcs = allRcs.filter((r) => r.studentId === (user.linkedEntityId ?? 'stu-1'));
      } else if (isParent) {
        const parent = await parentService.getParentById(user?.linkedEntityId ?? 'par-1');
        const allowedIds = parent?.studentIds ?? [];
        const myKids = allStus.filter((s) => allowedIds.includes(s.id));
        setChildren(myKids);

        const requestedChild = searchParams.get('child');
        if (requestedChild && !allowedIds.includes(requestedChild)) {
          setError('Accès refusé : cet élève n’est pas rattaché à votre compte parent.');
          setReportCards([]);
          return;
        }

        const activeChild = requestedChild || selectedChildId || myKids[0]?.id || '';
        if (activeChild && activeChild !== selectedChildId) {
          setSelectedChildId(activeChild);
        }
        visibleRcs = allRcs.filter(
          (r) => allowedIds.includes(r.studentId) && (!activeChild || r.studentId === activeChild)
        );
      }

      setReportCards(visibleRcs);
      setStudents(allStus);
      setClasses(allCls);
      setYears(allYrs);
      setSemesters(allSems);
      setResults(allRes);
      if (visibleRcs[0]) {
        setSelectedReportId((prev) =>
          visibleRcs.some((r) => r.id === prev) ? prev : visibleRcs[0].id
        );
      } else {
        setSelectedReportId('');
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [user, isParent, searchParams, selectedChildId]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const handleChildSwitch = (childId: string) => {
    setSelectedChildId(childId);
    setSearchParams({ child: childId });
  };

  const handlePrint = () => {
    window.print();
  };

  const handleDownload = () => {
    showToast('Téléchargement du bulletin PDF préparé', 'success', 'Utilisez la fenêtre d’impression pour enregistrer en PDF.');
    window.print();
  };

  if (isLoading) return <LoadingState />;
  if (error) return <ErrorState title="Accès restreint" message={error} onRetry={loadData} />;

  const activeRc = reportCards.find((r) => r.id === selectedReportId) ?? reportCards[0];
  const student = activeRc ? students.find((s) => s.id === activeRc.studentId) : undefined;
  const cls = activeRc ? classes.find((c) => c.id === activeRc.classId) : undefined;
  const year = activeRc ? years.find((y) => y.id === activeRc.academicYearId) : undefined;
  const semester = activeRc ? semesters.find((s) => s.id === activeRc.semesterId) : undefined;
  const result = activeRc ? results.find((r) => r.id === activeRc.resultId) : undefined;

  return (
    <div>
      <div className="no-print">
        <PageHeader
          title="Bulletins scolaires"
          subtitle="Prévisualisation officielle, impression et export PDF"
          actions={
            activeRc && (
              <>
                <Button variant="secondary" leftIcon={<Printer size={16} />} onClick={handlePrint}>
                  Imprimer
                </Button>
                <Button variant="primary" leftIcon={<Download size={16} />} onClick={handleDownload}>
                  Télécharger (PDF)
                </Button>
              </>
            )
          }
        />

        <div className="toolbar-row">
          <div className="filter-group">
            {isParent && children.length > 0 && (
              <div style={{ minWidth: 250 }}>
                <Select
                  label="Enfant"
                  value={selectedChildId}
                  onChange={(e) => handleChildSwitch(e.target.value)}
                  options={children.map((c) => ({
                    value: c.id,
                    label: `${c.firstName} ${c.lastName} (${c.matricule})`,
                  }))}
                />
              </div>
            )}

            {reportCards.length > 0 && (
              <div style={{ minWidth: 320 }}>
                <Select
                  label="Période / Bulletin"
                  value={activeRc?.id ?? ''}
                  onChange={(e) => setSelectedReportId(e.target.value)}
                  options={reportCards.map((rc) => {
                    const st = students.find((s) => s.id === rc.studentId);
                    const yr = years.find((y) => y.id === rc.academicYearId);
                    const sem = semesters.find((s) => s.id === rc.semesterId);
                    return {
                      value: rc.id,
                      label: `${st?.firstName ?? ''} ${st?.lastName ?? ''} — ${yr?.label ?? ''} (${sem?.name ?? ''})`,
                    };
                  })}
                />
              </div>
            )}
          </div>
        </div>
      </div>

      {!activeRc ? (
        <EmptyState
          title="Aucun bulletin disponible"
          description="Aucun bulletin n’est encore publié pour cet élève sur la période sélectionnée."
        />
      ) : (
        <article className="report-card-sheet">
          <div
            style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'flex-start',
              borderBottom: '2px solid var(--color-primary)',
              paddingBottom: '1.25rem',
              marginBottom: '1.5rem',
              flexWrap: 'wrap',
              gap: '1rem',
            }}
          >
            <div>
              <h2 className="text-serif" style={{ fontSize: '1.55rem', fontWeight: 700 }}>
                {activeRc.schoolName}
              </h2>
              <p style={{ color: 'var(--color-primary-text)', fontSize: '0.85rem', fontWeight: 600 }}>
                {activeRc.schoolMotto}
              </p>
              <p style={{ color: 'var(--text-secondary)', fontSize: '0.82rem', marginTop: 4 }}>
                {activeRc.schoolAddress}
              </p>
            </div>
            <div style={{ textAlign: 'right' }}>
              <Badge variant="primary">BULLETIN SCOLAIRE OFFICIEL</Badge>
              <div style={{ fontWeight: 700, fontSize: '1.05rem', marginTop: 6 }}>
                {year?.label} · {semester?.name}
              </div>
              <div style={{ fontSize: '0.8rem', color: 'var(--text-muted)' }}>
                Édité le {activeRc.generatedAt}
              </div>
            </div>
          </div>

          {/* Student Identity Box */}
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(190px, 1fr))',
              gap: '1rem',
              padding: '1rem 1.25rem',
              borderRadius: 'var(--radius-md)',
              backgroundColor: 'var(--bg-subtle)',
              marginBottom: '1.5rem',
            }}
          >
            <div>
              <div style={{ fontSize: '0.76rem', color: 'var(--text-muted)', textTransform: 'uppercase' }}>Élève</div>
              <div style={{ fontWeight: 700, fontSize: '1rem' }}>
                {student?.firstName} {student?.lastName}
              </div>
            </div>
            <div>
              <div style={{ fontSize: '0.76rem', color: 'var(--text-muted)', textTransform: 'uppercase' }}>Matricule</div>
              <div style={{ fontWeight: 600 }}>{student?.matricule}</div>
            </div>
            <div>
              <div style={{ fontSize: '0.76rem', color: 'var(--text-muted)', textTransform: 'uppercase' }}>Classe</div>
              <div style={{ fontWeight: 600 }}>{cls?.name} ({cls?.level})</div>
            </div>
            <div>
              <div style={{ fontSize: '0.76rem', color: 'var(--text-muted)', textTransform: 'uppercase' }}>Moyenne Générale</div>
              <div style={{ fontWeight: 700, color: 'var(--color-primary-text)', fontSize: '1.1rem' }}>
                {result ? `${result.generalAverage.toFixed(2)} / 20` : '—'}
              </div>
            </div>
          </div>

          {/* Subjects Table */}
          {result && (
            <div className="table-container" style={{ marginBottom: '1.5rem' }}>
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Discipline</th>
                    <th>Coeff.</th>
                    <th>Moyenne élève</th>
                    <th>Moyenne classe</th>
                    <th>Rang</th>
                    <th>Appréciation des professeurs</th>
                  </tr>
                </thead>
                <tbody>
                  {result.subjectResults.map((sr) => (
                    <tr key={sr.subjectId}>
                      <td><strong>{sr.subjectName}</strong></td>
                      <td>{sr.coefficient}</td>
                      <td><strong>{sr.average.toFixed(2)}</strong> / 20</td>
                      <td>{sr.classAverage ? `${sr.classAverage.toFixed(2)} / 20` : '—'}</td>
                      <td>{result.rankingEnabled && sr.rank ? `${sr.rank}e` : '—'}</td>
                      <td style={{ color: 'var(--text-secondary)' }}>{sr.teacherAppreciation}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {/* General Appreciation & Decision */}
          {result && (
            <div
              style={{
                display: 'grid',
                gridTemplateColumns: '2fr 1fr',
                gap: '1.25rem',
                marginBottom: '2rem',
              }}
            >
              <div style={{ padding: '1rem', borderRadius: 'var(--radius-md)', border: '1px solid var(--border-subtle)' }}>
                <div style={{ fontSize: '0.78rem', color: 'var(--text-muted)', textTransform: 'uppercase', marginBottom: 6 }}>
                  Appréciation générale du conseil de classe
                </div>
                <p style={{ fontSize: '0.92rem', lineHeight: 1.55 }}>{result.generalAppreciation}</p>
              </div>
              <div style={{ padding: '1rem', borderRadius: 'var(--radius-md)', border: '1px solid var(--border-subtle)' }}>
                <div style={{ fontSize: '0.78rem', color: 'var(--text-muted)', textTransform: 'uppercase', marginBottom: 6 }}>
                  Décision & Classement
                </div>
                <div style={{ display: 'flex', flexDirection: 'column', gap: 6 }}>
                  <div>
                    <strong>Rang :</strong>{' '}
                    {result.rankingEnabled && result.rank
                      ? `${result.rank}e sur ${result.totalStudents}`
                      : 'Non communiqué'}
                  </div>
                  <div>
                    <strong>Décision :</strong>{' '}
                    <Badge variant={result.deliberationDecision === 'ADMITTED' ? 'success' : 'warning'}>
                      {result.deliberationDecision === 'ADMITTED' ? 'Admis(e)' : 'En attente'}
                    </Badge>
                  </div>
                </div>
              </div>
            </div>
          )}

          {/* Signatures */}
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: '1fr 1fr',
              gap: '2rem',
              paddingTop: '1rem',
              borderTop: '1px solid var(--border-subtle)',
              fontSize: '0.86rem',
            }}
          >
            <div>
              <div style={{ color: 'var(--text-muted)', marginBottom: '2rem' }}>Le Professeur Principal</div>
              <div style={{ fontWeight: 600 }}>{activeRc.headTeacherSignature}</div>
            </div>
            <div style={{ textAlign: 'right' }}>
              <div style={{ color: 'var(--text-muted)', marginBottom: '2rem' }}>La Direction</div>
              <div style={{ fontWeight: 600 }}>{activeRc.principalSignature}</div>
            </div>
          </div>
        </article>
      )}
    </div>
  );
};
