import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Lock, Moon, Sun } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { useTheme } from '../../contexts/ThemeContext';
import { ROLE_DEFAULT_ROUTES } from '../../services/authService';
import { Button } from '../../components/ui/Button';
import { Checkbox, Input, PasswordInput } from '../../components/ui/FormControls';

export const LoginPage: React.FC = () => {
  const { login } = useAuth();
  const { theme, toggleTheme } = useTheme();
  const navigate = useNavigate();

  const [identifier, setIdentifier] = useState('');
  const [password, setPassword] = useState('');
  const [rememberMe, setRememberMe] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);

    if (!identifier.trim()) {
      setError('Veuillez saisir votre identifiant ou adresse e-mail.');
      return;
    }
    if (!password) {
      setError('Veuillez saisir votre mot de passe.');
      return;
    }

    setIsSubmitting(true);
    try {
      const user = await login({ identifier, password, rememberMe });
      navigate(ROLE_DEFAULT_ROUTES[user.role], { replace: true });
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Échec de la connexion.');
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
            style={{ fontSize: '2.35rem', lineHeight: 1.18, marginBottom: '1.15rem', color: 'var(--text-primary)' }}
          >
            L’excellence académique, pilotée avec rigueur et clarté.
          </h1>
          <p style={{ color: 'var(--text-secondary)', fontSize: '1rem', lineHeight: 1.65 }}>
            Accédez à votre espace personnel pour consulter les résultats, gérer les évaluations,
            suivre la scolarité et éditer les bulletins officiels de l’établissement.
          </p>
        </div>

        <div style={{ display: 'flex', gap: '2rem', fontSize: '0.84rem', color: 'var(--text-muted)' }}>
          <span>Année scolaire 2026–2027</span>
          <span>•</span>
          <span>Environnement sécurisé</span>
        </div>
      </section>

      <section className="auth-form-panel">
        <div className="auth-card">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '1.5rem' }}>
            <div>
              <h2 style={{ fontSize: '1.45rem', fontWeight: 700 }}>Connexion</h2>
              <p style={{ color: 'var(--text-secondary)', fontSize: '0.88rem', marginTop: 4 }}>
                Connectez-vous avec vos identifiants académiques.
              </p>
            </div>
            <button
              type="button"
              className="btn btn-ghost btn-icon"
              onClick={toggleTheme}
              aria-label="Changer de thème"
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
                marginBottom: '1.25rem',
                border: '1px solid rgba(184, 121, 130, 0.3)',
              }}
            >
              {error}
            </div>
          )}

          <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '1.1rem' }} noValidate>
            <Input
              label="Identifiant ou e-mail"
              type="email"
              placeholder="prenom.nom@lycee-monnet.fr"
              value={identifier}
              onChange={(e) => setIdentifier(e.target.value)}
              autoComplete="username"
              required
            />

            <PasswordInput
              label="Mot de passe"
              placeholder="••••••••"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              autoComplete="current-password"
              required
            />

            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '0.5rem' }}>
              <Checkbox
                label="Se souvenir de moi"
                checked={rememberMe}
                onChange={(e) => setRememberMe(e.target.checked)}
              />
              <Link to="/auth/forgot-password" style={{ fontSize: '0.84rem', fontWeight: 500 }}>
                Mot de passe oublié ?
              </Link>
            </div>

            <Button
              type="submit"
              variant="primary"
              size="lg"
              isLoading={isSubmitting}
              leftIcon={<Lock size={17} />}
              style={{ width: '100%', marginTop: '0.35rem' }}
            >
              Se connecter
            </Button>
          </form>

          <p style={{ textAlign: 'center', fontSize: '0.86rem', color: 'var(--text-secondary)', marginTop: '1.25rem' }}>
            Pas encore de compte ?{' '}
            <Link to="/auth/register" style={{ fontWeight: 600 }}>
              Créer un compte
            </Link>
          </p>
        </div>
      </section>
    </div>
  );
};
