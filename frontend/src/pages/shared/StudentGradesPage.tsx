import React, { useCallback, useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { subjectService } from '../../services/academicService';
import { assessmentService, gradeService } from '../../services/evaluationService';
import { parentService, studentService } from '../../services/peopleService';
import { Assessment, Grade, Student, Subject } from '../../types/domain';
import { Column, DataTable, PageHeader } from '../../components/ui/DataDisplay';
import { Badge } from '../../components/ui/Feedback';
import { Select } from '../../components/ui/FormControls';

export const StudentGradesPage: React.FC = () => {
  const { user } = useAuth();
  const [searchParams, setSearchParams] = useSearchParams();
  const isParent = user?.role === 'PARENT';

  const [children, setChildren] = useState<Student[]>([]);
  const [selectedChildId, setSelectedChildId] = useState(searchParams.get('child') ?? '');
  const [grades, setGrades] = useState<Grade[]>([]);
  const [assessments, setAssessments] = useState<Assessment[]>([]);
  const [subjects, setSubjects] = useState<Subject[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [allAss, allSubs, allStus] = await Promise.all([
        assessmentService.getAssessments(),
        subjectService.getSubjects(),
        studentService.getStudents(),
      ]);
      setAssessments(allAss);
      setSubjects(allSubs);

      let targetStudentId = user?.linkedEntityId ?? 'stu-1';
      if (isParent) {
        const parent = await parentService.getParentById(user?.linkedEntityId ?? 'par-1');
        const allowedIds = parent?.studentIds ?? [];
        const requestedChild = searchParams.get('child');
        if (requestedChild && !allowedIds.includes(requestedChild)) {
          throw new Error('Accès refusé : cet élève n’est pas rattaché à votre compte parent.');
        }
        const kids = allStus.filter((s) => allowedIds.includes(s.id));
        setChildren(kids);
        targetStudentId = requestedChild || selectedChildId || kids[0]?.id || '';
        if (!selectedChildId && targetStudentId) setSelectedChildId(targetStudentId);
      }

      if (targetStudentId) {
        const grds = await gradeService.getGradesByStudent(targetStudentId);
        setGrades(grds);
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [isParent, user, selectedChildId]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const columns: Column<Grade>[] = [
    {
      key: 'assessment',
      header: 'Évaluation',
      render: (g) => {
        const ass = assessments.find((a) => a.id === g.assessmentId);
        return <strong>{ass?.title ?? g.assessmentId}</strong>;
      },
    },
    {
      key: 'subject',
      header: 'Matière',
      render: (g) => {
        const ass = assessments.find((a) => a.id === g.assessmentId);
        const sub = subjects.find((s) => s.id === ass?.subjectId);
        return sub?.name ?? '—';
      },
    },
    {
      key: 'date',
      header: 'Date',
      render: (g) => assessments.find((a) => a.id === g.assessmentId)?.date ?? g.updatedAt,
    },
    {
      key: 'score',
      header: 'Note',
      render: (g) =>
        g.isAbsent ? (
          <Badge variant="error">Absent(e)</Badge>
        ) : (
          <Badge variant="primary">{g.score} / 20</Badge>
        ),
    },
    {
      key: 'status',
      header: 'Validation',
      render: (g) => (
        <Badge variant={g.status === 'VALIDATED' ? 'success' : 'warning'}>
          {g.status === 'VALIDATED' ? 'Validée' : 'En attente'}
        </Badge>
      ),
    },
    { key: 'comment', header: 'Appréciation', render: (g) => g.comment || '—' },
  ];

  return (
    <div>
      <PageHeader
        title={isParent ? 'Notes de mes enfants' : 'Mes notes'}
        subtitle="Consultation en lecture seule des notes saisies et validées"
        actions={
          isParent && children.length > 0 && (
            <div style={{ minWidth: 230 }}>
              <Select
                value={selectedChildId}
                onChange={(e) => {
                  setSelectedChildId(e.target.value);
                  setSearchParams({ child: e.target.value });
                }}
                options={children.map((c) => ({
                  value: c.id,
                  label: `${c.firstName} ${c.lastName}`,
                }))}
              />
            </div>
          )
        }
      />

      <DataTable
        columns={columns}
        data={grades}
        keyExtractor={(g) => g.id}
        isLoading={isLoading}
        error={error}
        onRetry={loadData}
        emptyTitle="Aucune note enregistrée"
      />
    </div>
  );
};
