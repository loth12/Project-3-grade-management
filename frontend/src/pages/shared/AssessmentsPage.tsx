import React, { useCallback, useEffect, useState } from 'react';
import { Plus, Send } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { useToast } from '../../contexts/ToastContext';
import { classService, subjectService } from '../../services/academicService';
import { assessmentService } from '../../services/evaluationService';
import { studentService, teacherService } from '../../services/peopleService';
import { Assessment, AssessmentType, Class, Subject } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { Column, DataTable, PageHeader } from '../../components/ui/DataDisplay';
import { Badge } from '../../components/ui/Feedback';
import { Input, Select } from '../../components/ui/FormControls';
import { Modal } from '../../components/ui/Overlays';

export const AssessmentsPage: React.FC = () => {
  const { user } = useAuth();
  const { showToast } = useToast();
  const navigate = useNavigate();

  const isTeacher = user?.role === 'TEACHER';
  const isAdmin = user?.role === 'ADMIN';
  const isStudent = user?.role === 'STUDENT';

  const [assessments, setAssessments] = useState<Assessment[]>([]);
  const [classes, setClasses] = useState<Class[]>([]);
  const [subjects, setSubjects] = useState<Subject[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const [modalOpen, setModalOpen] = useState(false);
  const [formState, setFormState] = useState({
    title: '',
    type: 'DEVOIR' as AssessmentType,
    classId: '',
    subjectId: '',
    date: '2026-12-12',
    maxScore: 20,
    description: '',
  });

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [allAssessments, allClasses, allSubjects] = await Promise.all([
        assessmentService.getAssessments({ academicYearId: 'ay-2026' }),
        classService.getClasses('ay-2026'),
        subjectService.getSubjects(),
      ]);

      let filtered = allAssessments;
      let allowedClasses = allClasses;
      let allowedSubjects = allSubjects;

      if (isTeacher) {
        const tid = user?.linkedEntityId ?? 'tch-1';
        filtered = allAssessments.filter((a) => a.teacherId === tid);
        const assignments = await teacherService.getTeacherAssignments(tid, 'ay-2026');
        const cIds = new Set(assignments.map((a) => a.classId));
        const sIds = new Set(assignments.map((a) => a.subjectId));
        allowedClasses = allClasses.filter((c) => cIds.has(c.id));
        allowedSubjects = allSubjects.filter((s) => sIds.has(s.id));
      } else if (isStudent) {
        const stu = await studentService.getStudentById(user?.linkedEntityId ?? 'stu-1');
        const enr = stu?.enrollments.find((e) => e.academicYearId === 'ay-2026');
        filtered = allAssessments.filter((a) => a.classId === enr?.classId);
      }

      setAssessments(filtered);
      setClasses(allowedClasses);
      setSubjects(allowedSubjects);
      if (allowedClasses[0] && !formState.classId) {
        setFormState((prev) => ({
          ...prev,
          classId: allowedClasses[0].id,
          subjectId: allowedSubjects[0]?.id ?? '',
        }));
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [isTeacher, isStudent, user, formState.classId]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!formState.title.trim()) {
      showToast('Le titre est obligatoire', 'error');
      return;
    }
    await assessmentService.createAssessment({
      ...formState,
      teacherId: user?.linkedEntityId ?? 'tch-1',
      academicYearId: 'ay-2026',
      semesterId: 'sem-2026-1',
      status: 'DRAFT',
    });
    showToast('Évaluation créée en brouillon', 'success');
    setModalOpen(false);
    loadData();
  };

  const columns: Column<Assessment>[] = [
    {
      key: 'title',
      header: 'Évaluation',
      render: (a) => (
        <div>
          <div style={{ fontWeight: 600 }}>{a.title}</div>
          <div style={{ fontSize: '0.78rem', color: 'var(--text-secondary)' }}>{a.description}</div>
        </div>
      ),
    },
    { key: 'type', header: 'Type', render: (a) => <Badge variant="info">{a.type}</Badge> },
    {
      key: 'class',
      header: 'Classe',
      render: (a) => classes.find((c) => c.id === a.classId)?.name ?? a.classId,
    },
    {
      key: 'subject',
      header: 'Matière',
      render: (a) => subjects.find((s) => s.id === a.subjectId)?.name ?? a.subjectId,
    },
    { key: 'date', header: 'Date', render: (a) => a.date },
    {
      key: 'status',
      header: 'Statut',
      render: (a) => (
        <Badge
          variant={
            a.status === 'VALIDATED' ? 'success' : a.status === 'SUBMITTED' ? 'warning' : 'neutral'
          }
        >
          {a.status === 'VALIDATED' ? 'Validée' : a.status === 'SUBMITTED' ? 'Soumise' : 'Brouillon'}
        </Badge>
      ),
    },
    {
      key: 'action',
      header: 'Actions',
      render: (a) =>
        (isTeacher || isAdmin) && (
          <Button
            variant="secondary"
            size="sm"
            leftIcon={<Send size={13} />}
            onClick={() => navigate(isAdmin ? '/admin/grades' : `/teacher/grades?assessment=${a.id}`)}
          >
            {isAdmin ? 'Examiner' : 'Saisir notes'}
          </Button>
        ),
    },
  ];

  return (
    <div>
      <PageHeader
        title="Gestion des évaluations"
        subtitle="Devoirs, interrogations, compositions et suivi de validation"
        actions={
          isTeacher && (
            <Button variant="primary" leftIcon={<Plus size={16} />} onClick={() => setModalOpen(true)}>
              Nouvelle évaluation
            </Button>
          )
        }
      />

      <DataTable
        columns={columns}
        data={assessments}
        keyExtractor={(a) => a.id}
        isLoading={isLoading}
        error={error}
        onRetry={loadData}
      />

      <Modal
        isOpen={modalOpen}
        onClose={() => setModalOpen(false)}
        title="Créer une évaluation"
        footer={
          <>
            <Button variant="secondary" onClick={() => setModalOpen(false)}>Annuler</Button>
            <Button type="submit" form="ass-form" variant="primary">Créer (Brouillon)</Button>
          </>
        }
      >
        <form id="ass-form" onSubmit={handleCreate} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
          <Input label="Titre" placeholder="Ex: Devoir Surveillé n°2" value={formState.title} onChange={(e) => setFormState({ ...formState, title: e.target.value })} required />
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '1rem' }}>
            <Select
              label="Type"
              value={formState.type}
              onChange={(e) => setFormState({ ...formState, type: e.target.value as AssessmentType })}
              options={[
                { value: 'DEVOIR', label: 'Devoir Surveillé' },
                { value: 'INTERROGATION', label: 'Interrogation' },
                { value: 'COMPOSITION', label: 'Composition' },
                { value: 'TP', label: 'Travaux Pratiques' },
              ]}
            />
            <Input label="Barème max" type="number" min={5} max={100} value={formState.maxScore} onChange={(e) => setFormState({ ...formState, maxScore: Number(e.target.value) })} required />
            <Select
              label="Classe"
              value={formState.classId}
              onChange={(e) => setFormState({ ...formState, classId: e.target.value })}
              options={classes.map((c) => ({ value: c.id, label: c.name }))}
            />
            <Select
              label="Matière"
              value={formState.subjectId}
              onChange={(e) => setFormState({ ...formState, subjectId: e.target.value })}
              options={subjects.map((s) => ({ value: s.id, label: s.name }))}
            />
          </div>
          <Input label="Date" type="date" value={formState.date} onChange={(e) => setFormState({ ...formState, date: e.target.value })} required />
          <Input label="Description" value={formState.description} onChange={(e) => setFormState({ ...formState, description: e.target.value })} />
        </form>
      </Modal>
    </div>
  );
};
