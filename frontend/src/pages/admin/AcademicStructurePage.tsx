import React, { useCallback, useEffect, useState } from 'react';
import { Plus } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { useToast } from '../../contexts/ToastContext';
import { academicYearService, classService, subjectService } from '../../services/academicService';
import { teacherService } from '../../services/peopleService';
import { AcademicYear, Class, ClassSubject, Semester, Series, Subject } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { Column, DataTable, PageHeader } from '../../components/ui/DataDisplay';
import { Badge } from '../../components/ui/Feedback';
import { Input, Select } from '../../components/ui/FormControls';
import { Modal, Tabs } from '../../components/ui/Overlays';

export const AcademicStructurePage: React.FC<{
  initialTab?: 'classes' | 'series' | 'subjects' | 'years';
}> = ({ initialTab = 'classes' }) => {
  const { user } = useAuth();
  const { showToast } = useToast();
  const isAdmin = user?.role === 'ADMIN';

  const [activeTab, setActiveTab] = useState<string>(initialTab);
  const [years, setYears] = useState<AcademicYear[]>([]);
  const [semesters, setSemesters] = useState<Semester[]>([]);
  const [seriesList, setSeriesList] = useState<Series[]>([]);
  const [classes, setClasses] = useState<Class[]>([]);
  const [subjects, setSubjects] = useState<Subject[]>([]);
  const [classSubjects, setClassSubjects] = useState<ClassSubject[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  // Modals
  const [classModalOpen, setClassModalOpen] = useState(false);
  const [newClass, setNewClass] = useState({ name: '', level: 'Seconde', seriesId: 'ser-g', room: '', capacity: 35 });

  const [subjectModalOpen, setSubjectModalOpen] = useState(false);
  const [newSubject, setNewSubject] = useState({ code: '', name: '', department: 'Sciences', defaultCoefficient: 3 });

  const [seriesModalOpen, setSeriesModalOpen] = useState(false);
  const [newSeries, setNewSeries] = useState({ code: '', name: '', description: '' });

  const [yearModalOpen, setYearModalOpen] = useState(false);
  const [newYear, setNewYear] = useState({ label: '2027-2028', startDate: '2027-09-01', endDate: '2028-07-02' });

  useEffect(() => {
    setActiveTab(initialTab);
  }, [initialTab]);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [yrs, sems, sers, cls, subs, cs] = await Promise.all([
        academicYearService.getAcademicYears(),
        academicYearService.getSemesters(),
        classService.getSeries(),
        classService.getClasses(),
        subjectService.getSubjects(),
        classService.getClassSubjects(),
      ]);

      let visibleClasses = cls;
      let visibleSubjects = subs;
      if (!isAdmin && user?.role === 'TEACHER') {
        const assignments = await teacherService.getTeacherAssignments(user.linkedEntityId ?? 'tch-1', 'ay-2026');
        const cIds = new Set(assignments.map((a) => a.classId));
        const sIds = new Set(assignments.map((a) => a.subjectId));
        visibleClasses = cls.filter((c) => cIds.has(c.id));
        visibleSubjects = subs.filter((s) => sIds.has(s.id));
      }

      setYears(yrs);
      setSemesters(sems);
      setSeriesList(sers);
      setClasses(visibleClasses);
      setSubjects(visibleSubjects);
      setClassSubjects(cs);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [isAdmin, user]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const handleCreateClass = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newClass.name.trim()) return;
    await classService.createClass({
      ...newClass,
      academicYearId: 'ay-2026',
    });
    showToast('Classe créée', 'success');
    setClassModalOpen(false);
    loadData();
  };

  const handleCreateSubject = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newSubject.name.trim() || !newSubject.code.trim()) return;
    await subjectService.createSubject(newSubject);
    showToast('Matière créée', 'success');
    setSubjectModalOpen(false);
    loadData();
  };

  const handleCreateSeries = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newSeries.code.trim() || !newSeries.name.trim()) return;
    await classService.createSeries(newSeries);
    showToast('Série créée', 'success');
    setSeriesModalOpen(false);
    loadData();
  };

  const handleCreateYear = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!newYear.label.trim()) return;
    await academicYearService.createAcademicYear({
      ...newYear,
      isCurrent: false,
      status: 'UPCOMING',
    });
    showToast('Année scolaire créée avec Semestres 1 et 2', 'success');
    setYearModalOpen(false);
    loadData();
  };

  const classColumns: Column<Class>[] = [
    { key: 'name', header: 'Classe', render: (c) => <strong>{c.name}</strong> },
    { key: 'level', header: 'Niveau', render: (c) => c.level },
    {
      key: 'series',
      header: 'Série',
      render: (c) => {
        const ser = seriesList.find((s) => s.id === c.seriesId);
        return <Badge variant="info">{ser ? `${ser.code} — ${ser.name}` : '—'}</Badge>;
      },
    },
    {
      key: 'year',
      header: 'Année scolaire',
      render: (c) => years.find((y) => y.id === c.academicYearId)?.label ?? c.academicYearId,
    },
    { key: 'room', header: 'Salle', render: (c) => c.room },
    {
      key: 'subjects',
      header: 'Matières affectées',
      render: (c) => classSubjects.filter((cs) => cs.classId === c.id).length,
    },
  ];

  const subjectColumns: Column<Subject>[] = [
    { key: 'code', header: 'Code', render: (s) => <Badge variant="primary">{s.code}</Badge> },
    { key: 'name', header: 'Matière', render: (s) => <strong>{s.name}</strong> },
    { key: 'department', header: 'Département', render: (s) => s.department },
    { key: 'coef', header: 'Coefficient par défaut', render: (s) => s.defaultCoefficient },
  ];

  const seriesColumns: Column<Series>[] = [
    { key: 'code', header: 'Code', render: (s) => <Badge variant="info">{s.code}</Badge> },
    { key: 'name', header: 'Intitulé', render: (s) => <strong>{s.name}</strong> },
    { key: 'desc', header: 'Description', render: (s) => s.description },
  ];

  const yearColumns: Column<AcademicYear>[] = [
    { key: 'label', header: 'Année scolaire', render: (y) => <strong>{y.label}</strong> },
    { key: 'dates', header: 'Période', render: (y) => `${y.startDate} → ${y.endDate}` },
    {
      key: 'semesters',
      header: 'Semestres',
      render: (y) =>
        semesters
          .filter((s) => s.academicYearId === y.id)
          .map((s) => s.name)
          .join(' · '),
    },
    {
      key: 'status',
      header: 'Statut',
      render: (y) => (
        <Badge variant={y.isCurrent ? 'success' : 'neutral'}>
          {y.isCurrent ? 'Année en cours' : y.status === 'ARCHIVED' ? 'Archivée' : 'À venir'}
        </Badge>
      ),
    },
  ];

  const tabs = isAdmin
    ? [
        { id: 'classes', label: 'Classes', count: classes.length },
        { id: 'subjects', label: 'Matières & Coefficients', count: subjects.length },
        { id: 'series', label: 'Séries', count: seriesList.length },
        { id: 'years', label: 'Années & Semestres', count: years.length },
      ]
    : [
        { id: 'classes', label: 'Mes classes', count: classes.length },
        { id: 'subjects', label: 'Mes matières', count: subjects.length },
      ];

  return (
    <div>
      <PageHeader
        title={isAdmin ? 'Structure académique' : 'Mes classes et matières'}
        subtitle="Organisation des années scolaires, séries, classes, matières et coefficients"
        actions={
          isAdmin && (
            <>
              {activeTab === 'classes' && (
                <Button variant="primary" leftIcon={<Plus size={16} />} onClick={() => setClassModalOpen(true)}>
                  Nouvelle classe
                </Button>
              )}
              {activeTab === 'subjects' && (
                <Button variant="primary" leftIcon={<Plus size={16} />} onClick={() => setSubjectModalOpen(true)}>
                  Nouvelle matière
                </Button>
              )}
              {activeTab === 'series' && (
                <Button variant="primary" leftIcon={<Plus size={16} />} onClick={() => setSeriesModalOpen(true)}>
                  Nouvelle série
                </Button>
              )}
              {activeTab === 'years' && (
                <Button variant="primary" leftIcon={<Plus size={16} />} onClick={() => setYearModalOpen(true)}>
                  Nouvelle année scolaire
                </Button>
              )}
            </>
          )
        }
      />

      <Tabs tabs={tabs} activeTab={activeTab} onChange={setActiveTab} />

      {activeTab === 'classes' && (
        <DataTable columns={classColumns} data={classes} keyExtractor={(c) => c.id} isLoading={isLoading} error={error} onRetry={loadData} />
      )}
      {activeTab === 'subjects' && (
        <DataTable columns={subjectColumns} data={subjects} keyExtractor={(s) => s.id} isLoading={isLoading} error={error} onRetry={loadData} />
      )}
      {activeTab === 'series' && isAdmin && (
        <DataTable columns={seriesColumns} data={seriesList} keyExtractor={(s) => s.id} isLoading={isLoading} error={error} onRetry={loadData} />
      )}
      {activeTab === 'years' && isAdmin && (
        <DataTable columns={yearColumns} data={years} keyExtractor={(y) => y.id} isLoading={isLoading} error={error} onRetry={loadData} />
      )}

      {/* Modals */}
      <Modal
        isOpen={classModalOpen}
        onClose={() => setClassModalOpen(false)}
        title="Créer une classe"
        footer={
          <>
            <Button variant="secondary" onClick={() => setClassModalOpen(false)}>Annuler</Button>
            <Button type="submit" form="cls-form" variant="primary">Créer</Button>
          </>
        }
      >
        <form id="cls-form" onSubmit={handleCreateClass} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
          <Input label="Nom de la classe" placeholder="Ex: 1ère S2" value={newClass.name} onChange={(e) => setNewClass({ ...newClass, name: e.target.value })} required />
          <Input label="Niveau" value={newClass.level} onChange={(e) => setNewClass({ ...newClass, level: e.target.value })} required />
          <Select
            label="Série"
            value={newClass.seriesId}
            onChange={(e) => setNewClass({ ...newClass, seriesId: e.target.value })}
            options={seriesList.map((s) => ({ value: s.id, label: `${s.code} — ${s.name}` }))}
          />
          <Input label="Salle" placeholder="Ex: Salle 208" value={newClass.room} onChange={(e) => setNewClass({ ...newClass, room: e.target.value })} />
        </form>
      </Modal>

      <Modal
        isOpen={subjectModalOpen}
        onClose={() => setSubjectModalOpen(false)}
        title="Créer une matière"
        footer={
          <>
            <Button variant="secondary" onClick={() => setSubjectModalOpen(false)}>Annuler</Button>
            <Button type="submit" form="sub-form" variant="primary">Créer</Button>
          </>
        }
      >
        <form id="sub-form" onSubmit={handleCreateSubject} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
          <Input label="Code" placeholder="Ex: PHILO" value={newSubject.code} onChange={(e) => setNewSubject({ ...newSubject, code: e.target.value })} required />
          <Input label="Intitulé" placeholder="Ex: Philosophie" value={newSubject.name} onChange={(e) => setNewSubject({ ...newSubject, name: e.target.value })} required />
          <Input label="Département" value={newSubject.department} onChange={(e) => setNewSubject({ ...newSubject, department: e.target.value })} required />
          <Input label="Coefficient par défaut" type="number" min={1} max={10} value={newSubject.defaultCoefficient} onChange={(e) => setNewSubject({ ...newSubject, defaultCoefficient: Number(e.target.value) })} required />
        </form>
      </Modal>

      <Modal
        isOpen={seriesModalOpen}
        onClose={() => setSeriesModalOpen(false)}
        title="Créer une série"
        footer={
          <>
            <Button variant="secondary" onClick={() => setSeriesModalOpen(false)}>Annuler</Button>
            <Button type="submit" form="ser-form" variant="primary">Créer</Button>
          </>
        }
      >
        <form id="ser-form" onSubmit={handleCreateSeries} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
          <Input label="Code" placeholder="Ex: STI2D" value={newSeries.code} onChange={(e) => setNewSeries({ ...newSeries, code: e.target.value })} required />
          <Input label="Nom" placeholder="Ex: Sciences et Technologies" value={newSeries.name} onChange={(e) => setNewSeries({ ...newSeries, name: e.target.value })} required />
          <Input label="Description" value={newSeries.description} onChange={(e) => setNewSeries({ ...newSeries, description: e.target.value })} />
        </form>
      </Modal>

      <Modal
        isOpen={yearModalOpen}
        onClose={() => setYearModalOpen(false)}
        title="Nouvelle année scolaire"
        footer={
          <>
            <Button variant="secondary" onClick={() => setYearModalOpen(false)}>Annuler</Button>
            <Button type="submit" form="yr-form" variant="primary">Créer</Button>
          </>
        }
      >
        <form id="yr-form" onSubmit={handleCreateYear} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
          <Input label="Libellé" placeholder="Ex: 2027-2028" value={newYear.label} onChange={(e) => setNewYear({ ...newYear, label: e.target.value })} required />
          <Input label="Date de rentrée" type="date" value={newYear.startDate} onChange={(e) => setNewYear({ ...newYear, startDate: e.target.value })} required />
          <Input label="Date de fin" type="date" value={newYear.endDate} onChange={(e) => setNewYear({ ...newYear, endDate: e.target.value })} required />
        </form>
      </Modal>
    </div>
  );
};
