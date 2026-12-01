import React, { useCallback, useEffect, useState } from 'react';
import { Eye, Pencil, Plus } from 'lucide-react';
import { useToast } from '../../contexts/ToastContext';
import { parentService, studentService } from '../../services/peopleService';
import { AccountStatus, Parent, Student } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { Column, DataTable, PageHeader } from '../../components/ui/DataDisplay';
import { Avatar, Badge } from '../../components/ui/Feedback';
import { Checkbox, Input, SearchInput } from '../../components/ui/FormControls';
import { Drawer, Modal } from '../../components/ui/Overlays';

export const ParentsPage: React.FC = () => {
  const { showToast } = useToast();

  const [parents, setParents] = useState<Parent[]>([]);
  const [students, setStudents] = useState<Student[]>([]);
  const [search, setSearch] = useState('');
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const [modalOpen, setModalOpen] = useState(false);
  const [editingParent, setEditingParent] = useState<Parent | null>(null);
  const [formState, setFormState] = useState({
    firstName: '',
    lastName: '',
    email: '',
    phone: '',
    address: '',
    profession: '',
    status: 'ACTIVE' as AccountStatus,
    studentIds: [] as string[],
  });

  const [selectedParent, setSelectedParent] = useState<Parent | null>(null);

  const loadData = useCallback(async () => {
    setIsLoading(true);
    setError(null);
    try {
      const [pars, stus] = await Promise.all([
        parentService.getParents(search),
        studentService.getStudents(),
      ]);
      setParents(pars);
      setStudents(stus);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [search]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const openCreate = () => {
    setEditingParent(null);
    setFormState({
      firstName: '',
      lastName: '',
      email: '',
      phone: '',
      address: '',
      profession: '',
      status: 'ACTIVE',
      studentIds: [],
    });
    setModalOpen(true);
  };

  const openEdit = (p: Parent) => {
    setEditingParent(p);
    setFormState({
      firstName: p.firstName,
      lastName: p.lastName,
      email: p.email,
      phone: p.phone,
      address: p.address,
      profession: p.profession,
      status: p.status,
      studentIds: p.studentIds,
    });
    setModalOpen(true);
  };

  const toggleStudentLink = (studentId: string) => {
    setFormState((prev) => ({
      ...prev,
      studentIds: prev.studentIds.includes(studentId)
        ? prev.studentIds.filter((id) => id !== studentId)
        : [...prev.studentIds, studentId],
    }));
  };

  const handleSave = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!formState.firstName.trim() || !formState.lastName.trim()) {
      showToast('Champs requis manquants', 'error');
      return;
    }
    if (editingParent) {
      await parentService.updateParent(editingParent.id, formState);
      showToast('Fiche parent mise à jour', 'success');
    } else {
      await parentService.createParent(formState);
      showToast('Parent créé', 'success');
    }
    setModalOpen(false);
    loadData();
  };

  const columns: Column<Parent>[] = [
    {
      key: 'name',
      header: 'Parent / Responsable',
      render: (p) => (
        <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem' }}>
          <Avatar firstName={p.firstName} lastName={p.lastName} size={34} />
          <div>
            <div style={{ fontWeight: 600 }}>{p.firstName} {p.lastName}</div>
            <div style={{ fontSize: '0.78rem', color: 'var(--text-secondary)' }}>{p.profession}</div>
          </div>
        </div>
      ),
    },
    { key: 'contact', header: 'Contact', render: (p) => <span>{p.email} · {p.phone}</span> },
    {
      key: 'children',
      header: 'Enfant(s) rattaché(s)',
      render: (p) => (
        <div style={{ display: 'flex', gap: 4, flexWrap: 'wrap' }}>
          {p.studentIds.length === 0 ? (
            <span className="text-muted">Aucun</span>
          ) : (
            p.studentIds.map((sid) => {
              const stu = students.find((s) => s.id === sid);
              return stu ? (
                <Badge key={sid} variant="primary">
                  {stu.firstName} {stu.lastName}
                </Badge>
              ) : null;
            })
          )}
        </div>
      ),
    },
    {
      key: 'status',
      header: 'Statut',
      render: (p) => (
        <Badge variant={p.status === 'ACTIVE' ? 'success' : 'error'}>
          {p.status === 'ACTIVE' ? 'Actif' : 'Inactif'}
        </Badge>
      ),
    },
    {
      key: 'actions',
      header: 'Actions',
      render: (p) => (
        <div style={{ display: 'flex', gap: '0.35rem' }} onClick={(e) => e.stopPropagation()}>
          <Button variant="ghost" size="sm" onClick={() => setSelectedParent(p)} title="Voir">
            <Eye size={15} />
          </Button>
          <Button variant="ghost" size="sm" onClick={() => openEdit(p)} title="Modifier">
            <Pencil size={15} />
          </Button>
        </div>
      ),
    },
  ];

  return (
    <div>
      <PageHeader
        title="Gestion des parents"
        subtitle="Responsables légaux et association aux élèves"
        actions={
          <Button variant="primary" leftIcon={<Plus size={16} />} onClick={openCreate}>
            Ajouter un parent
          </Button>
        }
      />

      <div className="toolbar-row">
        <SearchInput value={search} onChange={setSearch} placeholder="Rechercher un parent..." />
      </div>

      <DataTable
        columns={columns}
        data={parents}
        keyExtractor={(p) => p.id}
        isLoading={isLoading}
        error={error}
        onRetry={loadData}
        onRowClick={setSelectedParent}
      />

      <Modal
        isOpen={modalOpen}
        onClose={() => setModalOpen(false)}
        title={editingParent ? 'Modifier le parent' : 'Nouveau parent'}
        size="lg"
        footer={
          <>
            <Button variant="secondary" onClick={() => setModalOpen(false)}>Annuler</Button>
            <Button type="submit" form="parent-form" variant="primary">Enregistrer</Button>
          </>
        }
      >
        <form id="parent-form" onSubmit={handleSave} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '1rem' }}>
            <Input label="Prénom" value={formState.firstName} onChange={(e) => setFormState({ ...formState, firstName: e.target.value })} required />
            <Input label="Nom" value={formState.lastName} onChange={(e) => setFormState({ ...formState, lastName: e.target.value })} required />
            <Input label="E-mail" type="email" value={formState.email} onChange={(e) => setFormState({ ...formState, email: e.target.value })} required />
            <Input label="Téléphone" value={formState.phone} onChange={(e) => setFormState({ ...formState, phone: e.target.value })} required />
            <Input label="Profession" value={formState.profession} onChange={(e) => setFormState({ ...formState, profession: e.target.value })} />
            <Input label="Adresse" value={formState.address} onChange={(e) => setFormState({ ...formState, address: e.target.value })} />
          </div>

          <div>
            <div className="form-label" style={{ marginBottom: '0.5rem' }}>Associer des enfants</div>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '0.5rem', maxHeight: 160, overflowY: 'auto', padding: '0.75rem', borderRadius: 'var(--radius-md)', backgroundColor: 'var(--bg-subtle)' }}>
              {students.map((s) => (
                <Checkbox
                  key={s.id}
                  label={`${s.firstName} ${s.lastName} (${s.matricule})`}
                  checked={formState.studentIds.includes(s.id)}
                  onChange={() => toggleStudentLink(s.id)}
                />
              ))}
            </div>
          </div>
        </form>
      </Modal>

      <Drawer
        isOpen={Boolean(selectedParent)}
        onClose={() => setSelectedParent(null)}
        title={selectedParent ? `${selectedParent.firstName} ${selectedParent.lastName}` : ''}
      >
        {selectedParent && (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '1rem', fontSize: '0.9rem' }}>
            <div><strong>E-mail :</strong> {selectedParent.email}</div>
            <div><strong>Téléphone :</strong> {selectedParent.phone}</div>
            <div><strong>Profession :</strong> {selectedParent.profession}</div>
            <div><strong>Adresse :</strong> {selectedParent.address}</div>
            <div style={{ borderTop: '1px solid var(--border-subtle)', paddingTop: '0.85rem' }}>
              <strong>Enfants rattachés :</strong>
              <div style={{ marginTop: 8, display: 'flex', flexDirection: 'column', gap: 6 }}>
                {selectedParent.studentIds.map((sid) => {
                  const s = students.find((x) => x.id === sid);
                  return s ? (
                    <div key={sid} style={{ padding: '0.6rem 0.85rem', borderRadius: 'var(--radius-md)', backgroundColor: 'var(--bg-subtle)' }}>
                      <div style={{ fontWeight: 600 }}>{s.firstName} {s.lastName}</div>
                      <div style={{ fontSize: '0.8rem', color: 'var(--text-secondary)' }}>{s.matricule}</div>
                    </div>
                  ) : null;
                })}
              </div>
            </div>
          </div>
        )}
      </Drawer>
    </div>
  );
};
