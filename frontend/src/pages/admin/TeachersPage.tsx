import React, { useCallback, useEffect, useState } from 'react';
import { Copy, Eye, KeyRound, Pencil, Plus, Trash2 } from 'lucide-react';
import { useToast } from '../../contexts/ToastContext';
import { classService, subjectService } from '../../services/academicService';
import { teacherCodeService, teacherService } from '../../services/peopleService';
import {
  AccountStatus,
  Class,
  Subject,
  Teacher,
  TeacherAssignment,
  TeacherInvitationCode,
} from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { Column, DataTable, PageHeader } from '../../components/ui/DataDisplay';
import { Avatar, Badge } from '../../components/ui/Feedback';
import { Input, SearchInput, Select } from '../../components/ui/FormControls';
import { Drawer, Modal, Tabs } from '../../components/ui/Overlays';

export const TeachersPage: React.FC = () => {
  const { showToast } = useToast();

  const [activeTab, setActiveTab] = useState('teachers');
  const [teachers, setTeachers] = useState<Teacher[]>([]);
  const [assignments, setAssignments] = useState<TeacherAssignment[]>([]);
  const [invitationCodes, setInvitationCodes] = useState<TeacherInvitationCode[]>([]);
  const [classes, setClasses] = useState<Class[]>([]);
  const [subjects, setSubjects] = useState<Subject[]>([]);
  const [search, setSearch] = useState('');
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const [modalOpen, setModalOpen] = useState(false);
  const [editingTeacher, setEditingTeacher] = useState<Teacher | null>(null);
  const [formState, setFormState] = useState({
    matricule: '',
    firstName: '',
    lastName: '',
    email: '',
    phone: '',
    specialty: '',
    status: 'ACTIVE' as AccountStatus,
  });

  const [codeModalOpen, setCodeModalOpen] = useState(false);
  const [newCodeForm, setNewCodeForm] = useState({ label: '', specialty: 'Mathématiques' });

  const [selectedTeacher, setSelectedTeacher] = useState<Teacher | null>(null);
  const [assignClassId, setAssignClassId] = useState('');
  const [assignSubjectId, setAssignSubjectId] = useState('');

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [tchs, assgns, codes, cls, subs] = await Promise.all([
        teacherService.getTeachers({ search }),
        teacherService.getTeacherAssignments(undefined, 'ay-2026'),
        teacherCodeService.getCodes(),
        classService.getClasses('ay-2026'),
        subjectService.getSubjects(),
      ]);
      setTeachers(tchs);
      setAssignments(assgns);
      setInvitationCodes(codes);
      setClasses(cls);
      setSubjects(subs);
      if (cls[0] && !assignClassId) setAssignClassId(cls[0].id);
      if (subs[0] && !assignSubjectId) setAssignSubjectId(subs[0].id);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [search, assignClassId, assignSubjectId]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const openCreate = () => {
    setEditingTeacher(null);
    setFormState({
      matricule: `ENS-2026-0${teachers.length + 20}`,
      firstName: '',
      lastName: '',
      email: '',
      phone: '',
      specialty: 'Mathématiques',
      status: 'ACTIVE',
    });
    setModalOpen(true);
  };

  const openEdit = (t: Teacher) => {
    setEditingTeacher(t);
    setFormState({
      matricule: t.matricule,
      firstName: t.firstName,
      lastName: t.lastName,
      email: t.email,
      phone: t.phone,
      specialty: t.specialty,
      status: t.status,
    });
    setModalOpen(true);
  };

  const handleSave = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!formState.firstName.trim() || !formState.lastName.trim()) {
      showToast('Champs requis manquants', 'error');
      return;
    }
    if (editingTeacher) {
      await teacherService.updateTeacher(editingTeacher.id, formState);
      showToast('Enseignant mis à jour', 'success');
    } else {
      await teacherService.createTeacher({ ...formState, hireDate: new Date().toISOString().slice(0, 10) });
      showToast('Enseignant créé', 'success');
    }
    setModalOpen(false);
    loadData();
  };

  const handleGenerateCode = async (e: React.FormEvent) => {
    e.preventDefault();
    const created = await teacherCodeService.generateCode(newCodeForm);
    showToast('Code enseignant généré', 'success', `Code : ${created.code}`);
    setNewCodeForm({ label: '', specialty: 'Mathématiques' });
    setCodeModalOpen(false);
    loadData();
  };

  const handleCopyCode = async (code: string) => {
    try {
      await navigator.clipboard.writeText(code);
      showToast('Code copié dans le presse-papiers', 'info', code);
    } catch {
      showToast('Code prêt à être partagé', 'info', code);
    }
  };

  const handleRevokeCode = async (id: string) => {
    await teacherCodeService.revokeCode(id);
    showToast('Code révoqué', 'info');
    loadData();
  };

  const handleAddAssignment = async () => {
    if (!selectedTeacher || !assignClassId || !assignSubjectId) return;
    await teacherService.assignTeacher({
      teacherId: selectedTeacher.id,
      classId: assignClassId,
      subjectId: assignSubjectId,
      academicYearId: 'ay-2026',
    });
    showToast('Affectation ajoutée', 'success');
    loadData();
  };

  const handleRemoveAssignment = async (id: string) => {
    await teacherService.removeAssignment(id);
    showToast('Affectation retirée', 'info');
    loadData();
  };

  const columns: Column<Teacher>[] = [
    {
      key: 'name',
      header: 'Enseignant',
      render: (t) => (
        <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem' }}>
          <Avatar firstName={t.firstName} lastName={t.lastName} size={34} />
          <div>
            <div style={{ fontWeight: 600 }}>{t.firstName} {t.lastName}</div>
            <div style={{ fontSize: '0.78rem', color: 'var(--text-secondary)' }}>{t.matricule}</div>
          </div>
        </div>
      ),
    },
    { key: 'specialty', header: 'Spécialité', render: (t) => <Badge variant="info">{t.specialty}</Badge> },
    {
      key: 'assignments',
      header: 'Affectations (2026–2027)',
      render: (t) => {
        const count = assignments.filter((a) => a.teacherId === t.id).length;
        return <span>{count} classe(s) / matière(s)</span>;
      },
    },
    {
      key: 'status',
      header: 'Statut',
      render: (t) => (
        <Badge variant={t.status === 'ACTIVE' ? 'success' : 'error'}>
          {t.status === 'ACTIVE' ? 'Actif' : 'Inactif'}
        </Badge>
      ),
    },
    {
      key: 'actions',
      header: 'Actions',
      render: (t) => (
        <div style={{ display: 'flex', gap: '0.35rem' }} onClick={(e) => e.stopPropagation()}>
          <Button variant="ghost" size="sm" onClick={() => setSelectedTeacher(t)} title="Profil & affectations">
            <Eye size={15} />
          </Button>
          <Button variant="ghost" size="sm" onClick={() => openEdit(t)} title="Modifier">
            <Pencil size={15} />
          </Button>
        </div>
      ),
    },
  ];

  const codeColumns: Column<TeacherInvitationCode>[] = [
    {
      key: 'code',
      header: 'Code d’invitation',
      render: (c) => <strong className="text-mono">{c.code}</strong>,
    },
    { key: 'label', header: 'Libellé', render: (c) => c.label || '—' },
    { key: 'specialty', header: 'Spécialité', render: (c) => c.specialty || '—' },
    {
      key: 'status',
      header: 'Statut',
      render: (c) =>
        c.isUsed ? (
          <Badge variant="neutral">Utilisé ({c.usedByEmail})</Badge>
        ) : (
          <Badge variant="success">Disponible</Badge>
        ),
    },
    { key: 'createdAt', header: 'Créé le', render: (c) => c.createdAt },
    {
      key: 'actions',
      header: 'Actions',
      render: (c) => (
        <div style={{ display: 'flex', gap: '0.35rem' }}>
          {!c.isUsed && (
            <>
              <Button variant="ghost" size="sm" onClick={() => handleCopyCode(c.code)} title="Copier le code">
                <Copy size={15} />
              </Button>
              <Button variant="ghost" size="sm" onClick={() => handleRevokeCode(c.id)} title="Révoquer">
                <Trash2 size={15} style={{ color: 'var(--status-error)' }} />
              </Button>
            </>
          )}
        </div>
      ),
    },
  ];

  const teacherAssignments = selectedTeacher
    ? assignments.filter((a) => a.teacherId === selectedTeacher.id)
    : [];

  return (
    <div>
      <PageHeader
        title="Gestion des enseignants"
        subtitle="Corps professoral, affectations et attribution des codes d’inscription"
        actions={
          <>
            <Button variant="secondary" leftIcon={<KeyRound size={16} />} onClick={() => setCodeModalOpen(true)}>
              Attribuer un code
            </Button>
            <Button variant="primary" leftIcon={<Plus size={16} />} onClick={openCreate}>
              Ajouter un enseignant
            </Button>
          </>
        }
      />

      <Tabs
        activeTab={activeTab}
        onChange={setActiveTab}
        tabs={[
          { id: 'teachers', label: 'Enseignants', count: teachers.length },
          {
            id: 'codes',
            label: 'Codes d’invitation attribués',
            count: invitationCodes.filter((c) => !c.isUsed).length,
          },
        ]}
      />

      {activeTab === 'teachers' ? (
        <>
          <div className="toolbar-row">
            <SearchInput value={search} onChange={setSearch} placeholder="Nom, spécialité, matricule..." />
          </div>

          <DataTable
            columns={columns}
            data={teachers}
            keyExtractor={(t) => t.id}
            isLoading={isLoading}
            error={error}
            onRetry={loadData}
            onRowClick={setSelectedTeacher}
          />
        </>
      ) : (
        <DataTable
          columns={codeColumns}
          data={invitationCodes}
          keyExtractor={(c) => c.id}
          isLoading={isLoading}
          error={error}
          onRetry={loadData}
          emptyTitle="Aucun code attribué"
          emptyDescription="Cliquez sur « Attribuer un code » pour générer un code d’inscription enseignant."
        />
      )}

      <Modal
        isOpen={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editingTeacher ? 'Modifier l’enseignant' : 'Nouvel enseignant'}
        footer={
          <>
            <Button variant="secondary" onClick={() => setModalOpen(false)}>Annuler</Button>
            <Button type="submit" form="teacher-form" variant="primary">Enregistrer</Button>
          </>
        }
      >
        <form id="teacher-form" onSubmit={handleSave} style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '1rem' }}>
          <Input label="Matricule" value={formState.matricule} onChange={(e) => setFormState({ ...formState, matricule: e.target.value })} required />
          <Input label="Spécialité" value={formState.specialty} onChange={(e) => setFormState({ ...formState, specialty: e.target.value })} required />
          <Input label="Prénom" value={formState.firstName} onChange={(e) => setFormState({ ...formState, firstName: e.target.value })} required />
          <Input label="Nom" value={formState.lastName} onChange={(e) => setFormState({ ...formState, lastName: e.target.value })} required />
          <Input label="E-mail" type="email" value={formState.email} onChange={(e) => setFormState({ ...formState, email: e.target.value })} required />
          <Input label="Téléphone" value={formState.phone} onChange={(e) => setFormState({ ...formState, phone: e.target.value })} />
        </form>
      </Modal>

      <Modal
        isOpen={codeModalOpen}
        onClose={() => setCodeModalOpen(false)}
        title="Attribuer un code d’invitation enseignant"
        footer={
          <>
            <Button variant="secondary" onClick={() => setCodeModalOpen(false)}>Annuler</Button>
            <Button type="submit" form="code-form" variant="primary">Générer le code</Button>
          </>
        }
      >
        <form id="code-form" onSubmit={handleGenerateCode} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
          <Input
            label="Libellé / Motif (optionnel)"
            placeholder="Ex: Recrutement Physique-Chimie S2"
            value={newCodeForm.label}
            onChange={(e) => setNewCodeForm({ ...newCodeForm, label: e.target.value })}
          />
          <Input
            label="Spécialité associée (optionnel)"
            placeholder="Ex: Mathématiques"
            value={newCodeForm.specialty}
            onChange={(e) => setNewCodeForm({ ...newCodeForm, specialty: e.target.value })}
          />
        </form>
      </Modal>

      <Drawer
        isOpen={Boolean(selectedTeacher)}
        onClose={() => setSelectedTeacher(null)}
        title={selectedTeacher ? `${selectedTeacher.firstName} ${selectedTeacher.lastName}` : ''}
      >
        {selectedTeacher && (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '1.25rem' }}>
            <div style={{ fontSize: '0.9rem', display: 'flex', flexDirection: 'column', gap: 6 }}>
              <div><strong>Spécialité :</strong> {selectedTeacher.specialty}</div>
              <div><strong>E-mail :</strong> {selectedTeacher.email}</div>
              <div><strong>Téléphone :</strong> {selectedTeacher.phone}</div>
            </div>

            <div style={{ borderTop: '1px solid var(--border-subtle)', paddingTop: '1rem' }}>
              <h3 style={{ fontSize: '1rem', marginBottom: '0.75rem' }}>Affectations (2026–2027)</h3>
              <div style={{ display: 'flex', flexDirection: 'column', gap: '0.5rem', marginBottom: '1rem' }}>
                {teacherAssignments.map((a) => {
                  const cls = classes.find((c) => c.id === a.classId);
                  const sub = subjects.find((s) => s.id === a.subjectId);
                  return (
                    <div
                      key={a.id}
                      style={{
                        display: 'flex',
                        justifyContent: 'space-between',
                        alignItems: 'center',
                        padding: '0.6rem 0.85rem',
                        borderRadius: 'var(--radius-md)',
                        backgroundColor: 'var(--bg-subtle)',
                      }}
                    >
                      <span>
                        <strong>{cls?.name}</strong> — {sub?.name}
                      </span>
                      <Button variant="ghost" size="sm" onClick={() => handleRemoveAssignment(a.id)}>
                        <Trash2 size={14} style={{ color: 'var(--status-error)' }} />
                      </Button>
                    </div>
                  );
                })}
              </div>

              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '0.6rem', marginBottom: '0.75rem' }}>
                <Select
                  label="Classe"
                  value={assignClassId}
                  onChange={(e) => setAssignClassId(e.target.value)}
                  options={classes.map((c) => ({ value: c.id, label: c.name }))}
                />
                <Select
                  label="Matière"
                  value={assignSubjectId}
                  onChange={(e) => setAssignSubjectId(e.target.value)}
                  options={subjects.map((s) => ({ value: s.id, label: s.name }))}
                />
              </div>
              <Button variant="secondary" size="sm" leftIcon={<Plus size={14} />} onClick={handleAddAssignment}>
                Ajouter l’affectation
              </Button>
            </div>
          </div>
        )}
      </Drawer>
    </div>
  );
};
