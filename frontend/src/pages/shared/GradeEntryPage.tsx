import React, { useCallback, useEffect, useState } from 'react';
import { CheckCircle2, Lock, Save, Send } from 'lucide-react';
import { useSearchParams } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { useToast } from '../../contexts/ToastContext';
import { classService, subjectService } from '../../services/academicService';
import { assessmentService, gradeService } from '../../services/evaluationService';
import { studentService } from '../../services/peopleService';
import { Assessment, Class, Grade, Student, Subject } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { PageHeader } from '../../components/ui/DataDisplay';
import { Badge, EmptyState, ErrorState, LoadingState } from '../../components/ui/Feedback';
import { Checkbox, Select } from '../../components/ui/FormControls';
import { ConfirmationDialog } from '../../components/ui/Overlays';

interface DraftEntry {
  studentId: string;
  score: string;
  isAbsent: boolean;
  comment: string;
}

export const GradeEntryPage: React.FC = () => {
  const { user } = useAuth();
  const { showToast } = useToast();
  const [searchParams] = useSearchParams();

  const isAdmin = user?.role === 'ADMIN';
  const isTeacher = user?.role === 'TEACHER';

  const [assessments, setAssessments] = useState<Assessment[]>([]);
  const [selectedAssessmentId, setSelectedAssessmentId] = useState<string>(
    searchParams.get('assessment') ?? ''
  );
  const [classes, setClasses] = useState<Class[]>([]);
  const [subjects, setSubjects] = useState<Subject[]>([]);
  const [students, setStudents] = useState<Student[]>([]);
  const [entries, setEntries] = useState<Record<string, DraftEntry>>({});
  const [isLoading, setIsLoading] = useState(true);
  const [isSaving, setIsSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [confirmSubmitOpen, setConfirmSubmitOpen] = useState(false);

  const loadBase = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [allAss, allCls, allSubs] = await Promise.all([
        assessmentService.getAssessments({ academicYearId: 'ay-2026' }),
        classService.getClasses('ay-2026'),
        subjectService.getSubjects(),
      ]);

      const filteredAss = isTeacher
        ? allAss.filter((a) => a.teacherId === (user?.linkedEntityId ?? 'tch-1'))
        : allAss;

      setAssessments(filteredAss);
      setClasses(allCls);
      setSubjects(allSubs);

      if (filteredAss.length > 0 && !selectedAssessmentId) {
        const preferred = isAdmin
          ? filteredAss.find((a) => a.status === 'SUBMITTED') ?? filteredAss[0]
          : filteredAss[0];
        setSelectedAssessmentId(preferred.id);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [isAdmin, isTeacher, user, selectedAssessmentId]);

  useEffect(() => {
    loadBase();
  }, [loadBase]);

  const activeAssessment = assessments.find((a) => a.id === selectedAssessmentId);

  const loadAssessmentGrades = useCallback(async () => {
    if (!activeAssessment) return;
    const [clsStudents, existingGrades] = await Promise.all([
      studentService.getStudents({ academicYearId: 'ay-2026', classId: activeAssessment.classId }),
      gradeService.getGradesByAssessment(activeAssessment.id),
    ]);
    setStudents(clsStudents);

    const map: Record<string, DraftEntry> = {};
    clsStudents.forEach((stu) => {
      const g: Grade | undefined = existingGrades.find((item) => item.studentId === stu.id);
      map[stu.id] = {
        studentId: stu.id,
        score: g?.score !== null && g?.score !== undefined ? String(g.score) : '',
        isAbsent: g?.isAbsent ?? false,
        comment: g?.comment ?? '',
      };
    });
    setEntries(map);
  }, [activeAssessment]);

  useEffect(() => {
    loadAssessmentGrades();
  }, [loadAssessmentGrades]);

  const updateEntry = (studentId: string, patch: Partial<DraftEntry>) => {
    setEntries((prev) => ({
      ...prev,
      [studentId]: { ...prev[studentId], ...patch },
    }));
  };

  const handleSaveDraft = async () => {
    if (!activeAssessment) return;
    setIsSaving(true);
    try {
      const payload = Object.values(entries).map((entry) => {
        const parsed = entry.score.trim() === '' ? null : Number(entry.score);
        if (parsed !== null && (Number.isNaN(parsed) || parsed < 0 || parsed > activeAssessment.maxScore)) {
          throw new Error(`La note doit être comprise entre 0 et ${activeAssessment.maxScore}.`);
        }
        return {
          studentId: entry.studentId,
          score: parsed,
          isAbsent: entry.isAbsent,
          comment: entry.comment,
        };
      });
      await gradeService.saveGradesDraft(activeAssessment.id, payload);
      showToast('Brouillon enregistré', 'success');
      await loadBase();
    } catch (err) {
      showToast('Erreur de saisie', 'error', err instanceof Error ? err.message : 'Vérifiez les notes.');
    } finally {
      setIsSaving(false);
    }
  };

  const handleSubmitForValidation = async () => {
    if (!activeAssessment) return;
    await handleSaveDraft();
    await gradeService.submitGrades(activeAssessment.id);
    setConfirmSubmitOpen(false);
    showToast('Notes soumises à l’administration', 'success');
    await loadBase();
  };

  const handleAdminValidate = async () => {
    if (!activeAssessment) return;
    await gradeService.validateGrades(activeAssessment.id);
    showToast('Évaluation et notes validées', 'success');
    await loadBase();
  };

  if (isLoading) return <LoadingState />;
  if (error) return <ErrorState message={error} onRetry={loadBase} />;
  if (assessments.length === 0) {
    return (
      <EmptyState
        title="Aucune évaluation disponible"
        description="Créez d’abord une évaluation pour pouvoir saisir les notes."
      />
    );
  }

  const isLocked = activeAssessment?.status === 'VALIDATED';
  const activeClass = classes.find((c) => c.id === activeAssessment?.classId);
  const activeSubject = subjects.find((s) => s.id === activeAssessment?.subjectId);

  return (
    <div>
      <PageHeader
        title={isAdmin ? 'Validation des notes' : 'Saisie des notes'}
        subtitle="Workflow : Brouillon → Soumission → Validation administrative"
        actions={
          activeAssessment && (
            <>
              {isTeacher && !isLocked && (
                <>
                  <Button
                    variant="secondary"
                    leftIcon={<Save size={16} />}
                    onClick={handleSaveDraft}
                    isLoading={isSaving}
                  >
                    Enregistrer brouillon
                  </Button>
                  <Button
                    variant="primary"
                    leftIcon={<Send size={16} />}
                    onClick={() => setConfirmSubmitOpen(true)}
                    disabled={activeAssessment.status === 'SUBMITTED'}
                  >
                    {activeAssessment.status === 'SUBMITTED' ? 'Déjà soumise' : 'Soumettre pour validation'}
                  </Button>
                </>
              )}
              {isAdmin && activeAssessment.status !== 'VALIDATED' && (
                <Button variant="primary" leftIcon={<CheckCircle2 size={16} />} onClick={handleAdminValidate}>
                  Valider définitivement
                </Button>
              )}
            </>
          )
        }
      />

      <div className="card" style={{ marginBottom: '1.25rem' }}>
        <div style={{ display: 'flex', flexWrap: 'wrap', gap: '1.25rem', alignItems: 'flex-end', justifyContent: 'space-between' }}>
          <div style={{ minWidth: 320, flex: 1 }}>
            <Select
              label="Évaluation sélectionnée"
              value={selectedAssessmentId}
              onChange={(e) => setSelectedAssessmentId(e.target.value)}
              options={assessments.map((a) => ({
                value: a.id,
                label: `${a.title} (${classes.find((c) => c.id === a.classId)?.name ?? ''})`,
              }))}
            />
          </div>
          {activeAssessment && (
            <div style={{ display: 'flex', gap: '0.85rem', alignItems: 'center', flexWrap: 'wrap' }}>
              <Badge variant="primary">{activeClass?.name}</Badge>
              <Badge variant="info">{activeSubject?.name}</Badge>
              <Badge variant="neutral">Barème /{activeAssessment.maxScore}</Badge>
              <Badge
                variant={
                  activeAssessment.status === 'VALIDATED'
                    ? 'success'
                    : activeAssessment.status === 'SUBMITTED'
                    ? 'warning'
                    : 'neutral'
                }
              >
                {activeAssessment.status === 'VALIDATED'
                  ? 'Validée'
                  : activeAssessment.status === 'SUBMITTED'
                  ? 'En attente de validation'
                  : 'Brouillon'}
              </Badge>
            </div>
          )}
        </div>
      </div>

      {isLocked && (
        <div
          style={{
            display: 'flex',
            alignItems: 'center',
            gap: '0.6rem',
            padding: '0.75rem 1rem',
            borderRadius: 'var(--radius-md)',
            backgroundColor: 'var(--status-success-bg)',
            color: 'var(--status-success)',
            marginBottom: '1rem',
            fontSize: '0.88rem',
            fontWeight: 500,
          }}
        >
          <Lock size={16} />
          <span>
            Ces notes ont été validées par l’administration et sont désormais verrouillées.
          </span>
        </div>
      )}

      <div className="table-container">
        <table className="data-table">
          <thead>
            <tr>
              <th>Élève</th>
              <th>Note (/{activeAssessment?.maxScore ?? 20})</th>
              <th>Absence</th>
              <th>Appréciation</th>
            </tr>
          </thead>
          <tbody>
            {students.map((stu) => {
              const entry = entries[stu.id] ?? {
                studentId: stu.id,
                score: '',
                isAbsent: false,
                comment: '',
              };
              return (
                <tr key={stu.id}>
                  <td>
                    <div style={{ fontWeight: 600 }}>
                      {stu.firstName} {stu.lastName}
                    </div>
                    <div style={{ fontSize: '0.76rem', color: 'var(--text-secondary)' }}>{stu.matricule}</div>
                  </td>
                  <td style={{ width: 160 }}>
                    <input
                      type="number"
                      step="0.25"
                      min={0}
                      max={activeAssessment?.maxScore ?? 20}
                      disabled={isLocked || isAdmin || entry.isAbsent}
                      value={entry.isAbsent ? '' : entry.score}
                      onChange={(e) => updateEntry(stu.id, { score: e.target.value })}
                      className="form-control"
                      placeholder={entry.isAbsent ? 'Absent' : '—'}
                    />
                  </td>
                  <td style={{ width: 130 }}>
                    <Checkbox
                      label="Absent(e)"
                      disabled={isLocked || isAdmin}
                      checked={entry.isAbsent}
                      onChange={(e) =>
                        updateEntry(stu.id, {
                          isAbsent: e.target.checked,
                          score: e.target.checked ? '' : entry.score,
                        })
                      }
                    />
                  </td>
                  <td>
                    <input
                      type="text"
                      disabled={isLocked || isAdmin}
                      value={entry.comment}
                      onChange={(e) => updateEntry(stu.id, { comment: e.target.value })}
                      className="form-control"
                      placeholder="Observation..."
                    />
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>

      <ConfirmationDialog
        isOpen={confirmSubmitOpen}
        onClose={() => setConfirmSubmitOpen(false)}
        onConfirm={handleSubmitForValidation}
        title="Soumettre les notes pour validation"
        message="Une fois soumises, l’administration pourra valider définitivement ces notes. Confirmer la soumission ?"
        confirmLabel="Soumettre"
      />
    </div>
  );
};
