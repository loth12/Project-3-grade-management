import React, { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { BookOpen, ClipboardCheck, GraduationCap, Layers, PenSquare } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { classService, subjectService } from '../../services/academicService';
import { assessmentService } from '../../services/evaluationService';
import { studentService, teacherService } from '../../services/peopleService';
import { Assessment, Class, Subject } from '../../types/domain';
import { ChartCard, PageHeader, StatisticsCard } from '../../components/ui/DataDisplay';
import { Badge, ErrorState, LoadingState } from '../../components/ui/Feedback';

export const TeacherDashboard: React.FC = () => {
  const { user } = useAuth();
  const teacherId = user?.linkedEntityId ?? 'tch-1';

  const [classes, setClasses] = useState<Class[]>([]);
  const [subjects, setSubjects] = useState<Subject[]>([]);
  const [assessments, setAssessments] = useState<Assessment[]>([]);
  const [studentCount, setStudentCount] = useState(0);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [assignments, allClasses, allSubjects, myAssessments, allStudents] = await Promise.all([
        teacherService.getTeacherAssignments(teacherId, 'ay-2026'),
        classService.getClasses('ay-2026'),
        subjectService.getSubjects(),
        assessmentService.getAssessments({ teacherId, academicYearId: 'ay-2026' }),
        studentService.getStudents({ academicYearId: 'ay-2026' }),
      ]);

      const classIds = Array.from(new Set(assignments.map((a) => a.classId)));
      const subjectIds = Array.from(new Set(assignments.map((a) => a.subjectId)));

      setClasses(allClasses.filter((c) => classIds.includes(c.id)));
      setSubjects(allSubjects.filter((s) => subjectIds.includes(s.id)));
      setAssessments(myAssessments);
      setStudentCount(
        allStudents.filter((st) =>
          st.enrollments.some((e) => e.academicYearId === 'ay-2026' && classIds.includes(e.classId))
        ).length
      );
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Impossible de charger votre espace.');
    } finally {
      setIsLoading(false);
    }
  }, [teacherId]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  if (isLoading) return <LoadingState />;
  if (error) return <ErrorState message={error} onRetry={loadData} />;

  const pendingAssessments = assessments.filter((a) => a.status === 'DRAFT');

  return (
    <div>
      <PageHeader
        title={`Bonjour, ${user?.firstName} ${user?.lastName}`}
        subtitle="Espace Enseignant — Suivi de vos classes, évaluations et saisies de notes"
        actions={
          <>
            <Link to="/teacher/assessments" className="btn btn-secondary">
              <ClipboardCheck size={16} />
              Créer une évaluation
            </Link>
            <Link to="/teacher/grades" className="btn btn-primary">
              <PenSquare size={16} />
              Saisir des notes
            </Link>
          </>
        }
      />

      <div className="grid-stats">
        <StatisticsCard label="Classes assignées" value={classes.length} icon={<Layers size={20} />} />
        <StatisticsCard
          label="Élèves suivis"
          value={studentCount}
          icon={<GraduationCap size={20} />}
          accentColor="var(--color-accent-text)"
          accentBg="var(--color-accent-soft)"
        />
        <StatisticsCard
          label="Matières enseignées"
          value={subjects.length}
          icon={<BookOpen size={20} />}
          accentColor="var(--color-primary-text)"
          accentBg="var(--color-primary-soft)"
        />
        <StatisticsCard
          label="Saisies en attente"
          value={pendingAssessments.length}
          icon={<PenSquare size={20} />}
          accentColor="var(--color-secondary-text)"
          accentBg="var(--color-secondary-soft)"
        />
      </div>

      <div className="grid-2">
        <ChartCard title="Mes classes assignées" subtitle="Année scolaire 2026–2027">
          <div style={{ display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
            {classes.map((cls) => (
              <div
                key={cls.id}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'space-between',
                  padding: '0.75rem 1rem',
                  borderRadius: 'var(--radius-md)',
                  backgroundColor: 'var(--bg-subtle)',
                  border: '1px solid var(--border-subtle)',
                }}
              >
                <div>
                  <div style={{ fontWeight: 600 }}>{cls.name}</div>
                  <div style={{ fontSize: '0.8rem', color: 'var(--text-secondary)' }}>
                    {cls.level} · {cls.room}
                  </div>
                </div>
                <Link to="/teacher/students" className="btn btn-secondary btn-sm">
                  Voir les élèves
                </Link>
              </div>
            ))}
          </div>
        </ChartCard>

        <ChartCard title="Évaluations récentes" subtitle="Statut de validation">
          <div style={{ display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
            {assessments.map((ass) => (
              <div
                key={ass.id}
                style={{
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'space-between',
                  gap: '0.75rem',
                  padding: '0.75rem 1rem',
                  borderRadius: 'var(--radius-md)',
                  backgroundColor: 'var(--bg-subtle)',
                  border: '1px solid var(--border-subtle)',
                }}
              >
                <div>
                  <div style={{ fontWeight: 600, fontSize: '0.9rem' }}>{ass.title}</div>
                  <div style={{ fontSize: '0.78rem', color: 'var(--text-secondary)' }}>
                    {ass.date} · Barème /{ass.maxScore}
                  </div>
                </div>
                <Badge
                  variant={
                    ass.status === 'VALIDATED'
                      ? 'success'
                      : ass.status === 'SUBMITTED'
                      ? 'warning'
                      : 'neutral'
                  }
                >
                  {ass.status === 'VALIDATED'
                    ? 'Validée'
                    : ass.status === 'SUBMITTED'
                    ? 'Soumise'
                    : 'Brouillon'}
                </Badge>
              </div>
            ))}
          </div>
        </ChartCard>
      </div>
    </div>
  );
};
