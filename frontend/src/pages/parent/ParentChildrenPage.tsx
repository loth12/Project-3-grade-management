import React, { useCallback, useEffect, useState } from 'react';
import { FileText, GraduationCap, History, PenSquare, Plus } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { useToast } from '../../contexts/ToastContext';
import { classService } from '../../services/academicService';
import { isValidMatricule } from '../../services/authService';
import { reportCardService, resultService } from '../../services/evaluationService';
import { parentService, studentService } from '../../services/peopleService';
import { Class, ReportCard, Result, Student } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { PageHeader } from '../../components/ui/DataDisplay';
import { Avatar, Badge, EmptyState, ErrorState, LoadingState } from '../../components/ui/Feedback';
import { Input } from '../../components/ui/FormControls';
import { Modal } from '../../components/ui/Overlays';

export const ParentChildrenPage: React.FC = () => {
  const { user } = useAuth();
  const { showToast } = useToast();
  const navigate = useNavigate();
  const parentId = user?.linkedEntityId ?? 'par-1';

  const [children, setChildren] = useState<Student[]>([]);
  const [classes, setClasses] = useState<Class[]>([]);
  const [results, setResults] = useState<Result[]>([]);
  const [reportCards, setReportCards] = useState<ReportCard[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const [linkModalOpen, setLinkModalOpen] = useState(false);
  const [newMatricule, setNewMatricule] = useState('');
  const [isLinking, setIsLinking] = useState(false);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [parent, allStudents, allClasses, allResults, allReports] = await Promise.all([
        parentService.getParentById(parentId),
        studentService.getStudents(),
        classService.getClasses(),
        resultService.getResults(),
        reportCardService.getReportCards(),
      ]);

      const myChildren = allStudents.filter((s) => parent?.studentIds.includes(s.id));
      const myIds = new Set(myChildren.map((c) => c.id));
      setChildren(myChildren);
      setClasses(allClasses);
      setResults(allResults.filter((r) => myIds.has(r.studentId)));
      setReportCards(allReports.filter((rc) => myIds.has(rc.studentId)));
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [parentId]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const handleLinkChild = async (e: React.FormEvent) => {
    e.preventDefault();
    const mat = newMatricule.trim().toUpperCase();
    if (!isValidMatricule(mat)) {
      showToast('Format de matricule invalide', 'error', '4 à 32 caractères, sans espaces.');
      return;
    }

    setIsLinking(true);
    try {
      const [parent, allStudents] = await Promise.all([
        parentService.getParentById(parentId),
        studentService.getStudents(),
      ]);
      const matched = allStudents.find((s) => s.matricule.toUpperCase() === mat);
      if (!matched) {
        throw new Error(`Aucun élève trouvé avec le matricule "${mat}".`);
      }
      if (parent?.studentIds.includes(matched.id)) {
        throw new Error('Cet élève est déjà rattaché à votre compte.');
      }
      await parentService.updateParent(parentId, {
        studentIds: [...(parent?.studentIds ?? []), matched.id],
      });
      showToast('Enfant rattaché avec succès', 'success', `${matched.firstName} ${matched.lastName}`);
      setNewMatricule('');
      setLinkModalOpen(false);
      await loadData();
    } catch (err) {
      showToast('Impossible de rattacher l’enfant', 'error', err instanceof Error ? err.message : 'Erreur.');
    } finally {
      setIsLinking(false);
    }
  };

  if (isLoading) return <LoadingState />;
  if (error) return <ErrorState message={error} onRetry={loadData} />;

  return (
    <div>
      <PageHeader
        title="Mes enfants"
        subtitle="Liste de tous les élèves rattachés à votre compte parent et accès direct à leurs bulletins"
        actions={
          <Button variant="primary" leftIcon={<Plus size={16} />} onClick={() => setLinkModalOpen(true)}>
            Rattacher un enfant
          </Button>
        }
      />

      {children.length === 0 ? (
        <EmptyState
          title="Aucun enfant rattaché"
          description="Ajoutez le matricule d’un élève pour consulter ses notes et bulletins."
          action={
            <Button variant="primary" onClick={() => setLinkModalOpen(true)}>
              Rattacher un enfant
            </Button>
          }
        />
      ) : (
        <div className="grid-2">
          {children.map((child) => {
            const currentEnr = child.enrollments.find((e) => e.academicYearId === 'ay-2026')
              ?? child.enrollments[child.enrollments.length - 1];
            const cls = classes.find((c) => c.id === currentEnr?.classId);
            const childResults = results.filter((r) => r.studentId === child.id);
            const latestResult = childResults[0];
            const childReports = reportCards.filter((rc) => rc.studentId === child.id);

            return (
              <div key={child.id} className="card" style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: '0.75rem' }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '0.85rem' }}>
                    <Avatar firstName={child.firstName} lastName={child.lastName} size={46} />
                    <div>
                      <h3 style={{ fontSize: '1.1rem', fontWeight: 700 }}>
                        {child.firstName} {child.lastName}
                      </h3>
                      <div style={{ fontSize: '0.82rem', color: 'var(--text-secondary)' }}>
                        Matricule : <strong className="text-mono">{child.matricule}</strong>
                      </div>
                    </div>
                  </div>
                  <Badge variant="primary">{cls?.name ?? 'Non affecté'}</Badge>
                </div>

                <div
                  style={{
                    display: 'grid',
                    gridTemplateColumns: '1fr 1fr',
                    gap: '0.75rem',
                    padding: '0.85rem',
                    borderRadius: 'var(--radius-md)',
                    backgroundColor: 'var(--bg-subtle)',
                    fontSize: '0.86rem',
                  }}
                >
                  <div>
                    <div style={{ color: 'var(--text-muted)', fontSize: '0.76rem' }}>Classe actuelle</div>
                    <div style={{ fontWeight: 600, display: 'flex', alignItems: 'center', gap: 5 }}>
                      <GraduationCap size={14} />
                      {cls?.name ?? '—'} ({cls?.level ?? '—'})
                    </div>
                  </div>
                  <div>
                    <div style={{ color: 'var(--text-muted)', fontSize: '0.76rem' }}>Dernière moyenne</div>
                    <div style={{ fontWeight: 700, color: 'var(--color-primary-text)' }}>
                      {latestResult ? `${latestResult.generalAverage.toFixed(2)} / 20` : 'En attente'}
                    </div>
                  </div>
                </div>

                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '0.5rem' }}>
                  <Button
                    variant="primary"
                    size="sm"
                    leftIcon={<FileText size={14} />}
                    onClick={() => navigate(`/parent/report-cards?child=${child.id}`)}
                  >
                    Bulletins ({childReports.length})
                  </Button>
                  <Button
                    variant="secondary"
                    size="sm"
                    leftIcon={<PenSquare size={14} />}
                    onClick={() => navigate(`/parent/grades?child=${child.id}`)}
                  >
                    Notes
                  </Button>
                  <Button
                    variant="secondary"
                    size="sm"
                    leftIcon={<History size={14} />}
                    onClick={() => navigate(`/parent/history?child=${child.id}`)}
                  >
                    Historique
                  </Button>
                </div>
              </div>
            );
          })}
        </div>
      )}

      <Modal
        isOpen={linkModalOpen}
        onClose={() => setLinkModalOpen(false)}
        title="Rattacher un autre enfant"
        footer={
          <>
            <Button variant="secondary" onClick={() => setLinkModalOpen(false)}>Annuler</Button>
            <Button type="submit" form="link-child-form" variant="primary" isLoading={isLinking}>
              Rattacher
            </Button>
          </>
        }
      >
        <form id="link-child-form" onSubmit={handleLinkChild} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
          <Input
            label="Matricule de l’enfant"
            placeholder="Ex: ELV-2026-002"
            value={newMatricule}
            onChange={(e) => setNewMatricule(e.target.value)}
            hint="Saisissez le matricule exact communiqué par l’établissement."
            required
          />
        </form>
      </Modal>
    </div>
  );
};
