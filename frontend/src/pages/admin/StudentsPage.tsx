import React, { useCallback, useEffect, useState } from 'react';
import { Eye, FileText, Pencil, Plus, Trash2 } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { useToast } from '../../contexts/ToastContext';
import { academicYearService, classService } from '../../services/academicService';
import { reportCardService, resultService } from '../../services/evaluationService';
import { parentService, studentService, teacherService } from '../../services/peopleService';
import { AcademicYear, AccountStatus, Class, Parent, ReportCard, Result, Student } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { Column, DataTable, PageHeader } from '../../components/ui/DataDisplay';
import { Avatar, Badge, Pagination } from '../../components/ui/Feedback';
import { Input, SearchInput, Select } from '../../components/ui/FormControls';
import { ConfirmationDialog, Drawer, Modal, Tabs } from '../../components/ui/Overlays';

const PAGE_SIZE = 6;

export const StudentsPage: React.FC = () => {
  const { user } = useAuth();
  const { showToast } = useToast();
  const navigate = useNavigate();
  const isAdmin = user?.role === 'ADMIN';

  const [students, setStudents] = useState<Student[]>([]);
  const [classes, setClasses] = useState<Class[]>([]);
  const [years, setYears] = useState<AcademicYear[]>([]);
  const [parents, setParents] = useState<Parent[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const [search, setSearch] = useState('');
  const [classFilter, setClassFilter] = useState('');
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);

  // Form Modal
  const [modalOpen, setModalOpen] = useState(false);
  const [editingStudent, setEditingStudent] = useState<Student | null>(null);
  const [formState, setFormState] = useState({
    matricule: '',
    firstName: '',
    lastName: '',
    email: '',
    dateOfBirth: '2011-01-01',
    gender: 'F' as 'M' | 'F',
    address: '',
    classId: '',
    parentId: '',
    status: 'ACTIVE' as AccountStatus,
  });
  const [isSaving, setIsSaving] = useState(false);

  // Profile Drawer
  const [selectedStudent, setSelectedStudent] = useState<Student | null>(null);
  const [profileTab, setProfileTab] = useState('info');
  const [studentResults, setStudentResults] = useState<Result[]>([]);
  const [studentReports, setStudentReports] = useState<ReportCard[]>([]);

  // Delete Confirm
  const [deleteTarget, setDeleteTarget] = useState<Student | null>(null);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [allStudents, allClasses, allYears, allParents] = await Promise.all([
        studentService.getStudents({ search, classId: classFilter || undefined, status: statusFilter || undefined }),
        classService.getClasses(),
        academicYearService.getAcademicYears(),
        parentService.getParents(),
      ]);

      let visibleStudents = allStudents;
      if (!isAdmin && user?.role === 'TEACHER') {
        const assignments = await teacherService.getTeacherAssignments(user.linkedEntityId ?? 'tch-1', 'ay-2026');
        const allowedClassIds = new Set(assignments.map((a) => a.classId));
        visibleStudents = allStudents.filter((s) =>
          s.enrollments.some((e) => e.academicYearId === 'ay-2026' && allowedClassIds.has(e.classId))
        );
      }

      setStudents(visibleStudents);
      setClasses(allClasses);
      setYears(allYears);
      setParents(allParents);
      setPage(1);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [search, classFilter, statusFilter, isAdmin, user]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const openProfile = async (student: Student) => {
    setSelectedStudent(student);
    setProfileTab('info');
    const [res, rcs] = await Promise.all([
      resultService.getResults({ studentId: student.id }),
      reportCardService.getReportCards({ studentId: student.id }),
    ]);
    setStudentResults(res);
    setStudentReports(rcs);
  };

  const openCreateModal = () => {
    setEditingStudent(null);
    const currentClasses = classes.filter((c) => c.academicYearId === 'ay-2026');
    setFormState({
      matricule: `ELV-2026-0${students.length + 10}`,
      firstName: '',
      lastName: '',
      email: '',
      dateOfBirth: '2011-05-10',
      gender: 'F',
      address: '',
      classId: currentClasses[0]?.id ?? '',
      parentId: '',
      status: 'ACTIVE',
    });
    setModalOpen(true);
  };

  const openEditModal = (student: Student) => {
    setEditingStudent(student);
    const currentEnr = student.enrollments.find((e) => e.academicYearId === 'ay-2026');
    setFormState({
      matricule: student.matricule,
      firstName: student.firstName,
      lastName: student.lastName,
      email: student.email,
      dateOfBirth: student.dateOfBirth,
      gender: student.gender,
      address: student.address,
      classId: currentEnr?.classId ?? '',
      parentId: student.parentIds[0] ?? '',
      status: student.status,
    });
    setModalOpen(true);
  };

  const handleSave = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!formState.firstName.trim() || !formState.lastName.trim() || !formState.email.trim()) {
      showToast('Champs requis manquants', 'error', 'Veuillez remplir le nom, le prénom et l’e-mail.');
      return;
    }

    setIsSaving(true);
    try {
      const parentIds = formState.parentId ? [formState.parentId] : [];
      if (editingStudent) {
        const otherEnrollments = editingStudent.enrollments.filter((en) => en.academicYearId !== 'ay-2026');
        const enrollments = formState.classId
          ? [...otherEnrollments, { academicYearId: 'ay-2026', classId: formState.classId, status: 'ENROLLED' as const }]
          : otherEnrollments;

        await studentService.updateStudent(editingStudent.id, {
          matricule: formState.matricule,
          firstName: formState.firstName,
          lastName: formState.lastName,
          email: formState.email,
          dateOfBirth: formState.dateOfBirth,
          gender: formState.gender,
          address: formState.address,
          status: formState.status,
          parentIds,
          enrollments,
        });
        showToast('Élève mis à jour', 'success');
      } else {
        await studentService.createStudent({
          matricule: formState.matricule,
          firstName: formState.firstName,
          lastName: formState.lastName,
          email: formState.email,
          dateOfBirth: formState.dateOfBirth,
          gender: formState.gender,
          address: formState.address,
          status: formState.status,
          parentIds,
          enrollments: formState.classId
            ? [{ academicYearId: 'ay-2026', classId: formState.classId, status: 'ENROLLED' }]
            : [],
        });
        showToast('Élève créé avec succès', 'success');
      }
      setModalOpen(false);
      await loadData();
    } catch (err) {
      showToast('Erreur', 'error', err instanceof Error ? err.message : 'Opération impossible.');
    } finally {
      setIsSaving(false);
    }
  };

  const handleDelete = async () => {
    if (!deleteTarget) return;
    await studentService.deleteStudent(deleteTarget.id);
    showToast('Élève supprimé', 'success');
    setDeleteTarget(null);
    loadData();
  };

  const getClassName = (classId?: string) =>
    classes.find((c) => c.id === classId)?.name ?? 'Non affecté';

  const getYearLabel = (yearId: string) =>
    years.find((y) => y.id === yearId)?.label ?? yearId;

  const currentYearClasses = classes.filter((c) => c.academicYearId === 'ay-2026');
  const paginated = students.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);

  const columns: Column<Student>[] = [
    {
      key: 'identity',
      header: 'Élève',
      render: (s) => (
        <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem' }}>
          <Avatar firstName={s.firstName} lastName={s.lastName} size={34} />
          <div>
            <div style={{ fontWeight: 600 }}>
              {s.firstName} {s.lastName}
            </div>
            <div style={{ fontSize: '0.78rem', color: 'var(--text-secondary)' }}>{s.matricule}</div>
          </div>
        </div>
      ),
    },
    {
      key: 'class',
      header: 'Classe (2026–2027)',
      render: (s) => {
        const enr = s.enrollments.find((e) => e.academicYearId === 'ay-2026');
        return <Badge variant="primary">{getClassName(enr?.classId)}</Badge>;
      },
    },
    {
      key: 'email',
      header: 'E-mail',
      render: (s) => <span style={{ color: 'var(--text-secondary)' }}>{s.email}</span>,
    },
    {
      key: 'status',
      header: 'Statut',
      render: (s) => (
        <Badge variant={s.status === 'ACTIVE' ? 'success' : 'error'}>
          {s.status === 'ACTIVE' ? 'Actif' : 'Inactif'}
        </Badge>
      ),
    },
    {
      key: 'actions',
      header: 'Actions',
      render: (s) => (
        <div style={{ display: 'flex', gap: '0.35rem' }} onClick={(e) => e.stopPropagation()}>
          <Button variant="ghost" size="sm" onClick={() => openProfile(s)} title="Voir le profil">
            <Eye size={15} />
          </Button>
          {isAdmin && (
            <>
              <Button variant="ghost" size="sm" onClick={() => openEditModal(s)} title="Modifier">
                <Pencil size={15} />
              </Button>
              <Button variant="ghost" size="sm" onClick={() => setDeleteTarget(s)} title="Supprimer">
                <Trash2 size={15} style={{ color: 'var(--status-error)' }} />
              </Button>
            </>
          )}
        </div>
      ),
    },
  ];

  return (
    <div>
      <PageHeader
        title={isAdmin ? 'Gestion des élèves' : 'Élèves de mes classes'}
        subtitle="Liste centralisée, inscriptions par année scolaire et profils académiques"
        actions={
          isAdmin && (
            <Button variant="primary" leftIcon={<Plus size={16} />} onClick={openCreateModal}>
              Ajouter un élève
            </Button>
          )
        }
      />

      <div className="toolbar-row">
        <div className="filter-group">
          <SearchInput
            value={search}
            onChange={setSearch}
            placeholder="Nom, prénom, matricule..."
          />
          <div style={{ minWidth: 190 }}>
            <Select
              value={classFilter}
              onChange={(e) => setClassFilter(e.target.value)}
              options={[
                { value: '', label: 'Toutes les classes' },
                ...currentYearClasses.map((c) => ({ value: c.id, label: c.name })),
              ]}
            />
          </div>
          {isAdmin && (
            <div style={{ minWidth: 160 }}>
              <Select
                value={statusFilter}
                onChange={(e) => setStatusFilter(e.target.value)}
                options={[
                  { value: '', label: 'Tous les statuts' },
                  { value: 'ACTIVE', label: 'Actifs' },
                  { value: 'INACTIVE', label: 'Inactifs' },
                ]}
              />
            </div>
          )}
        </div>
      </div>

      <DataTable
        columns={columns}
        data={paginated}
        keyExtractor={(s) => s.id}
        isLoading={isLoading}
        error={error}
        onRetry={loadData}
        onRowClick={openProfile}
        emptyTitle="Aucun élève trouvé"
        emptyDescription="Modifiez vos filtres ou ajoutez un nouvel élève."
      />

      <Pagination
        page={page}
        pageSize={PAGE_SIZE}
        totalItems={students.length}
        onPageChange={setPage}
      />

      {/* Create / Edit Modal */}
      <Modal
        isOpen={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editingStudent ? 'Modifier la fiche élève' : 'Nouvel élève'}
        size="lg"
        footer={
          <>
            <Button variant="secondary" onClick={() => setModalOpen(false)}>
              Annuler
            </Button>
            <Button type="submit" form="student-form" variant="primary" isLoading={isSaving}>
              {editingStudent ? 'Enregistrer' : 'Créer l’élève'}
            </Button>
          </>
        }
      >
        <form id="student-form" onSubmit={handleSave} style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '1rem' }}>
          <Input
            label="Matricule"
            value={formState.matricule}
            onChange={(e) => setFormState({ ...formState, matricule: e.target.value })}
            required
          />
          <Select
            label="Statut du compte"
            value={formState.status}
            onChange={(e) => setFormState({ ...formState, status: e.target.value as AccountStatus })}
            options={[
              { value: 'ACTIVE', label: 'Actif' },
              { value: 'INACTIVE', label: 'Inactif' },
            ]}
          />
          <Input
            label="Prénom"
            value={formState.firstName}
            onChange={(e) => setFormState({ ...formState, firstName: e.target.value })}
            required
          />
          <Input
            label="Nom"
            value={formState.lastName}
            onChange={(e) => setFormState({ ...formState, lastName: e.target.value })}
            required
          />
          <Input
            label="E-mail"
            type="email"
            value={formState.email}
            onChange={(e) => setFormState({ ...formState, email: e.target.value })}
            required
          />
          <Input
            label="Date de naissance"
            type="date"
            value={formState.dateOfBirth}
            onChange={(e) => setFormState({ ...formState, dateOfBirth: e.target.value })}
          />
          <Select
            label="Classe (2026–2027)"
            value={formState.classId}
            onChange={(e) => setFormState({ ...formState, classId: e.target.value })}
            options={[
              { value: '', label: 'Non affecté' },
              ...currentYearClasses.map((c) => ({ value: c.id, label: c.name })),
            ]}
          />
          <Select
            label="Parent / Responsable légal"
            value={formState.parentId}
            onChange={(e) => setFormState({ ...formState, parentId: e.target.value })}
            options={[
              { value: '', label: 'Aucun parent rattaché' },
              ...parents.map((p) => ({ value: p.id, label: `${p.firstName} ${p.lastName}` })),
            ]}
          />
          <div style={{ gridColumn: '1 / -1' }}>
            <Input
              label="Adresse"
              value={formState.address}
              onChange={(e) => setFormState({ ...formState, address: e.target.value })}
            />
          </div>
        </form>
      </Modal>

      {/* Profile Drawer */}
      <Drawer
        isOpen={Boolean(selectedStudent)}
        onClose={() => setSelectedStudent(null)}
        title={selectedStudent ? `${selectedStudent.firstName} ${selectedStudent.lastName}` : ''}
      >
        {selectedStudent && (
          <div>
            <Tabs
              activeTab={profileTab}
              onChange={setProfileTab}
              tabs={[
                { id: 'info', label: 'Identité & Parents' },
                { id: 'history', label: 'Historique' },
                { id: 'results', label: 'Résultats & Bulletins' },
              ]}
            />

            {profileTab === 'info' && (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '1rem', fontSize: '0.9rem' }}>
                <div><strong>Matricule :</strong> {selectedStudent.matricule}</div>
                <div><strong>E-mail :</strong> {selectedStudent.email}</div>
                <div><strong>Date de naissance :</strong> {selectedStudent.dateOfBirth}</div>
                <div><strong>Adresse :</strong> {selectedStudent.address || '—'}</div>
                <div>
                  <strong>Parent(s) rattaché(s) :</strong>
                  <div style={{ marginTop: 6, display: 'flex', flexDirection: 'column', gap: 6 }}>
                    {selectedStudent.parentIds.length === 0 ? (
                      <span className="text-muted">Aucun parent associé</span>
                    ) : (
                      selectedStudent.parentIds.map((pid) => {
                        const p = parents.find((x) => x.id === pid);
                        return p ? (
                          <div key={p.id} style={{ padding: '0.5rem 0.75rem', borderRadius: 'var(--radius-md)', backgroundColor: 'var(--bg-subtle)' }}>
                            <div style={{ fontWeight: 600 }}>{p.firstName} {p.lastName}</div>
                            <div style={{ fontSize: '0.8rem', color: 'var(--text-secondary)' }}>
                              {p.email} · {p.phone}
                            </div>
                          </div>
                        ) : null;
                      })
                    )}
                  </div>
                </div>
              </div>
            )}

            {profileTab === 'history' && (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
                {selectedStudent.enrollments.map((enr) => (
                  <div
                    key={`${enr.academicYearId}-${enr.classId}`}
                    style={{
                      padding: '0.85rem 1rem',
                      borderRadius: 'var(--radius-md)',
                      backgroundColor: 'var(--bg-subtle)',
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'center',
                    }}
                  >
                    <div>
                      <div style={{ fontWeight: 600 }}>{getClassName(enr.classId)}</div>
                      <div style={{ fontSize: '0.8rem', color: 'var(--text-secondary)' }}>
                        Année scolaire {getYearLabel(enr.academicYearId)}
                      </div>
                    </div>
                    <Badge variant={enr.status === 'ENROLLED' ? 'primary' : 'success'}>
                      {enr.status === 'ENROLLED' ? 'En cours' : 'Terminée'}
                    </Badge>
                  </div>
                ))}
              </div>
            )}

            {profileTab === 'results' && (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '0.85rem' }}>
                {studentResults.map((r) => (
                  <div
                    key={r.id}
                    style={{
                      padding: '0.9rem 1rem',
                      borderRadius: 'var(--radius-md)',
                      backgroundColor: 'var(--bg-subtle)',
                    }}
                  >
                    <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: 4 }}>
                      <strong>{getYearLabel(r.academicYearId)}</strong>
                      <Badge variant="primary">{r.generalAverage.toFixed(2)}/20</Badge>
                    </div>
                    <div style={{ fontSize: '0.82rem', color: 'var(--text-secondary)' }}>
                      {r.generalAppreciation}
                    </div>
                  </div>
                ))}
                {studentReports.length > 0 && (
                  <Button
                    variant="secondary"
                    leftIcon={<FileText size={15} />}
                    onClick={() => navigate(isAdmin ? '/admin/report-cards' : '/teacher/results')}
                  >
                    Voir les bulletins ({studentReports.length})
                  </Button>
                )}
              </div>
            )}
          </div>
        )}
      </Drawer>

      <ConfirmationDialog
        isOpen={Boolean(deleteTarget)}
        onClose={() => setDeleteTarget(null)}
        onConfirm={handleDelete}
        title="Supprimer l’élève"
        message={`Confirmez-vous la suppression de ${deleteTarget?.firstName} ${deleteTarget?.lastName} ?`}
        confirmLabel="Supprimer"
        isDanger
      />
    </div>
  );
};
