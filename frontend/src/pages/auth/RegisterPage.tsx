import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Moon, Plus, ShieldCheck, Sun, Trash2, UserPlus } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { useTheme } from '../../contexts/ThemeContext';
import { useToast } from '../../contexts/ToastContext';
import { isValidMatricule, ROLE_DEFAULT_ROUTES } from '../../services/authService';
import { UserRole } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { Input, PasswordInput, Select } from '../../components/ui/FormControls';

const STATUS_DESCRIPTIONS: Record<UserRole, string> = {
  STUDENT: 'Accès à vos notes, moyennes, évaluations et bulletins scolaires.',
  PARENT: 'Suivi de la scolarité, des résultats et des bulletins de tous vos enfants.',
  TEACHER: 'Gestion de vos classes, évaluations et saisie des notes (code établissement requis).',
  ADMIN: 'Administration complète de l’établissement (code direction requis).',
};

export const RegisterPage: React.FC = () => {
  const { register } = useAuth();
  const { theme, toggleTheme } = useTheme();
  const { showToast } = useToast();
  const navigate = useNavigate();

  const [formState, setFormState] = useState({
    role: 'STUDENT' as UserRole,
    firstName: '',
    lastName: '',
    email: '',
    phone: '',
    password: '',
    confirmPassword: '',
    invitationCode: '',
    specialty: '',
    matricule: '',
    profession: '',
    address: '',
  });
  const [childMatricules, setChildMatricules] = useState<string[]>(['']);
  const [error, setError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const isPrivileged = formState.role === 'ADMIN' || formState.role === 'TEACHER';

  const handleChildMatriculeChange = (index: number, value: string) => {
    setChildMatricules((prev) => prev.map((item, i) => (i === index ? value : item)));
  };

  const handleAddChildField = () => {
    setChildMatricules((prev) => [...prev, '']);
  };

  const handleRemoveChildField = (index: number) => {
    if (childMatricules.length <= 1) return;
    setChildMatricules((prev) => prev.filter((_, i) => i !== index));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);

    if (!formState.firstName.trim() || !formState.lastName.trim()) {
      setError('Veuillez renseigner votre prénom et votre nom.');
      return;
    }
    if (!formState.email.trim()) {
      setError('Veuillez saisir votre adresse e-mail.');
      return;
    }

    if (formState.role === 'STUDENT') {
      const mat = formState.matricule.trim();
      if (!mat) {
        setError('Le matricule élève est obligatoire.');
        return;
      }
      if (!isValidMatricule(mat)) {
        setError('Format du matricule invalide (4 à 32 caractères, sans espaces, lettres/chiffres/tirets).');
        return;
      }
    }

    if (formState.role === 'PARENT') {
      const cleaned = childMatricules.map((m) => m.trim()).filter(Boolean);
      if (cleaned.length === 0) {
        setError('Veuillez saisir le matricule d’au moins un enfant.');
        return;
      }
      for (const mat of cleaned) {
        if (!isValidMatricule(mat)) {
          setError(`Format de matricule invalide : "${mat}" (sans espaces, 4 caractères minimum).`);
          return;
        }
      }
    }

    if (isPrivileged && !formState.invitationCode.trim()) {
      setError('Un code de vérification est requis pour ce statut.');
      return;
    }
    if (formState.password.length < 8) {
      setError('Le mot de passe doit contenir au moins 8 caractères.');
      return;
    }
    if (formState.password !== formState.confirmPassword) {
      setError('Les mots de passe ne correspondent pas.');
      return;
    }

    setIsSubmitting(true);
    try {
      const user = await register({
        ...formState,
        childMatricules: formState.role === 'PARENT' ? childMatricules : undefined,
      });
      showToast('Compte créé avec succès', 'success', `Bienvenue ${user.firstName} !`);
      navigate(ROLE_DEFAULT_ROUTES[user.role], { replace: true });
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Impossible de créer le compte.');
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="auth-page">
      <section className="auth-brand-panel">
        <div style={{ display: 'flex', alignItems: 'center', gap: '0.85rem' }}>
          <div className="brand-crest" style={{ width: 44, height: 44, fontSize: '0.9rem' }}>
            IFRI
          </div>
          <div>
            <div style={{ fontWeight: 700, fontSize: '1.12rem', color: 'var(--text-primary)' }}>
              IFRI <span style={{ fontWeight: 500, fontSize: '0.9rem', color: 'var(--text-secondary)' }}>(Institut de Formation et de Recherche en Informatique)</span>
            </div>
            <div style={{ fontSize: '0.76rem', color: 'var(--color-primary-text)', letterSpacing: '0.05em', textTransform: 'uppercase', fontWeight: 600 }}>
              Projet de Gestion Scolaire
            </div>
          </div>
        </div>

        <div style={{ maxWidth: 460 }}>
          <h1
            className="text-serif"
            style={{ fontSize: '2.25rem', lineHeight: 1.18, marginBottom: '1.15rem', color: 'var(--text-primary)' }}
          >
            Créez votre espace académique personnel.
          </h1>
          <p style={{ color: 'var(--text-secondary)', fontSize: '1rem', lineHeight: 1.65 }}>
            Précisez votre statut (élève, parent, enseignant ou administrateur) afin d’obtenir
            un accès adapté et sécurisé à vos services scolaires.
          </p>
        </div>

        <div style={{ display: 'flex', gap: '2rem', fontSize: '0.84rem', color: 'var(--text-muted)' }}>
          <span>Année scolaire 2026–2027</span>
          <span>•</span>
          <span>Contrôle d’accès par statut</span>
        </div>
      </section>

      <section className="auth-form-panel">
        <div className="auth-card" style={{ maxWidth: 510 }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '1.15rem' }}>
            <div>
              <h2 style={{ fontSize: '1.45rem', fontWeight: 700 }}>Créer un compte</h2>
              <p style={{ color: 'var(--text-secondary)', fontSize: '0.88rem', marginTop: 4 }}>
                Renseignez votre statut et vos informations personnelles.
              </p>
            </div>
            <button
              type="button"
              className="btn btn-ghost btn-icon"
              onClick={toggleTheme}
              aria-label={theme === 'dark' ? 'Passer en mode clair' : 'Passer en mode sombre'}
            >
              {theme === 'dark' ? <Sun size={18} /> : <Moon size={18} />}
            </button>
          </div>

          {error && (
            <div
              role="alert"
              style={{
                padding: '0.75rem 0.9rem',
                borderRadius: 'var(--radius-md)',
                backgroundColor: 'var(--status-error-bg)',
                color: 'var(--status-error)',
                fontSize: '0.86rem',
                marginBottom: '1rem',
                border: '1px solid rgba(208, 28, 31, 0.3)',
              }}
            >
              {error}
            </div>
          )}

          <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '0.9rem' }} noValidate>
            <Select
              label="Votre statut"
              value={formState.role}
              onChange={(e) => setFormState({ ...formState, role: e.target.value as UserRole, invitationCode: '' })}
              hint={STATUS_DESCRIPTIONS[formState.role]}
              required
              options={[
                { value: 'STUDENT', label: 'Élève' },
                { value: 'PARENT', label: 'Parent d’élève' },
                { value: 'TEACHER', label: 'Enseignant' },
                { value: 'ADMIN', label: 'Administrateur' },
              ]}
            />

            {formState.role === 'STUDENT' && (
              <Input
                label="Matricule élève"
                placeholder="Ex: ELV-2026-015"
                value={formState.matricule}
                onChange={(e) => setFormState({ ...formState, matricule: e.target.value })}
                hint="Identifiant unique sans espaces (ex: ELV-2026-015)."
                required
              />
            )}

            {formState.role === 'PARENT' && (
              <div
                style={{
                  padding: '0.9rem',
                  borderRadius: 'var(--radius-md)',
                  backgroundColor: 'var(--bg-subtle)',
                  border: '1px solid var(--border-default)',
                  display: 'flex',
                  flexDirection: 'column',
                  gap: '0.75rem',
                }}
              >
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8 }}>
                  <span style={{ fontSize: '0.84rem', fontWeight: 600 }}>
                    Enfant(s) rattaché(s) <span className="form-required">*</span>
                  </span>
                  <Button
                    type="button"
                    variant="secondary"
                    size="sm"
                    leftIcon={<Plus size={14} />}
                    onClick={handleAddChildField}
                  >
                    Ajouter un autre enfant
                  </Button>
                </div>

                {childMatricules.map((mat, idx) => (
                  <div key={idx} style={{ display: 'flex', alignItems: 'flex-end', gap: '0.5rem' }}>
                    <div style={{ flex: 1 }}>
                      <Input
                        label={idx === 0 ? 'Matricule de l’enfant' : `Matricule enfant ${idx + 1}`}
                        placeholder="Ex: ELV-2026-001"
                        value={mat}
                        onChange={(e) => handleChildMatriculeChange(idx, e.target.value)}
                        required
                      />
                    </div>
                    {childMatricules.length > 1 && (
                      <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => handleRemoveChildField(idx)}
                        aria-label="Retirer ce matricule"
                        style={{ marginBottom: 2 }}
                      >
                        <Trash2 size={15} style={{ color: 'var(--status-error)' }} />
                      </Button>
                    )}
                  </div>
                ))}

                <Input
                  label="Profession (optionnel)"
                  placeholder="Ex: Architecte"
                  value={formState.profession}
                  onChange={(e) => setFormState({ ...formState, profession: e.target.value })}
                />
              </div>
            )}

            {isPrivileged && (
              <div
                style={{
                  padding: '0.85rem',
                  borderRadius: 'var(--radius-md)',
                  backgroundColor: 'var(--bg-subtle)',
                  border: '1px solid var(--border-default)',
                  display: 'flex',
                  flexDirection: 'column',
                  gap: '0.75rem',
                }}
              >
                <div style={{ display: 'flex', alignItems: 'center', gap: 6, fontSize: '0.8rem', fontWeight: 600, color: 'var(--color-primary-text)' }}>
                  <ShieldCheck size={15} />
                  <span>Vérification requise pour ce statut</span>
                </div>
                <Input
                  label={formState.role === 'ADMIN' ? 'Code d’autorisation direction' : 'Code d’invitation enseignant'}
                  placeholder="Code attribué par l’administration"
                  value={formState.invitationCode}
                  onChange={(e) => setFormState({ ...formState, invitationCode: e.target.value })}
                  required
                />
                {formState.role === 'TEACHER' && (
                  <Input
                    label="Spécialité / Discipline"
                    placeholder="Ex: Mathématiques, Français..."
                    value={formState.specialty}
                    onChange={(e) => setFormState({ ...formState, specialty: e.target.value })}
                  />
                )}
              </div>
            )}

            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '0.85rem' }}>
              <Input
                label="Prénom"
                placeholder="Ex: Nadia"
                value={formState.firstName}
                onChange={(e) => setFormState({ ...formState, firstName: e.target.value })}
                required
              />
              <Input
                label="Nom"
                placeholder="Ex: Bernard"
                value={formState.lastName}
                onChange={(e) => setFormState({ ...formState, lastName: e.target.value })}
                required
              />
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: '1.2fr 1fr', gap: '0.85rem' }}>
              <Input
                label="Adresse e-mail"
                type="email"
                placeholder="prenom.nom@lycee-monnet.fr"
                value={formState.email}
                onChange={(e) => setFormState({ ...formState, email: e.target.value })}
                autoComplete="email"
                required
              />
              <Input
                label="Téléphone"
                type="tel"
                placeholder="+33 6 00 00 00 00"
                value={formState.phone}
                onChange={(e) => setFormState({ ...formState, phone: e.target.value })}
              />
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '0.85rem' }}>
              <PasswordInput
                label="Mot de passe"
                placeholder="Min. 8 caractères"
                value={formState.password}
                onChange={(e) => setFormState({ ...formState, password: e.target.value })}
                autoComplete="new-password"
                required
              />
              <PasswordInput
                label="Confirmer"
                placeholder="Répétez"
                value={formState.confirmPassword}
                onChange={(e) => setFormState({ ...formState, confirmPassword: e.target.value })}
                autoComplete="new-password"
                required
              />
            </div>

            <Button
              type="submit"
              variant="primary"
              size="lg"
              isLoading={isSubmitting}
              leftIcon={<UserPlus size={17} />}
              style={{ width: '100%', marginTop: '0.35rem' }}
            >
              Créer mon compte
            </Button>
          </form>

          <p style={{ textAlign: 'center', fontSize: '0.86rem', color: 'var(--text-secondary)', marginTop: '1.15rem' }}>
            Vous avez déjà un compte ?{' '}
            <Link to="/auth/login" style={{ fontWeight: 600 }}>
              Se connecter
            </Link>
          </p>
        </div>
      </section>
    </div>
  );
};
