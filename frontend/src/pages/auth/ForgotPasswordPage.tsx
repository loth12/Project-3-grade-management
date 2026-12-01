import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowLeft, CheckCircle2, Mail, Moon, Sun } from 'lucide-react';
import { useTheme } from '../../contexts/ThemeContext';
import { authService } from '../../services/authService';
import { Button } from '../../components/ui/Button';
import { Input } from '../../components/ui/FormControls';

export const ForgotPasswordPage: React.FC = () => {
  const { theme, toggleTheme } = useTheme();
  const [email, setEmail] = useState('');
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [sent, setSent] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setIsSubmitting(true);
    try {
      await authService.requestPasswordReset(email);
      setSent(true);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Une erreur est survenue.');
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div
      style={{
        minHeight: '100vh',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        padding: '1.5rem',
        backgroundColor: 'var(--bg-main)',
      }}
    >
      <div className="auth-card">
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '1.25rem' }}>
          <Link
            to="/auth/login"
            style={{ display: 'inline-flex', alignItems: 'center', gap: 6, fontSize: '0.85rem' }}
          >
            <ArrowLeft size={15} />
            Retour à la connexion
          </Link>
          <button
            type="button"
            className="btn btn-ghost btn-icon"
            onClick={toggleTheme}
            aria-label={theme === 'dark' ? 'Passer en mode clair' : 'Passer en mode sombre'}
          >
            {theme === 'dark' ? <Sun size={18} /> : <Moon size={18} />}
          </button>
        </div>

        {sent ? (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '0.85rem' }}>
            <div style={{ color: 'var(--status-success)' }}>
              <CheckCircle2 size={36} />
            </div>
            <h2 style={{ fontSize: '1.3rem' }}>Instructions envoyées</h2>
            <p style={{ color: 'var(--text-secondary)', fontSize: '0.9rem' }}>
              Si un compte correspond à l’adresse <strong>{email}</strong>, un lien de réinitialisation
              vient d’être envoyé.
            </p>
            <Link to="/auth/login" className="btn btn-primary" style={{ marginTop: '0.5rem' }}>
              Revenir à la page de connexion
            </Link>
          </div>
        ) : (
          <>
            <h2 style={{ fontSize: '1.35rem', marginBottom: '0.4rem' }}>Mot de passe oublié</h2>
            <p style={{ color: 'var(--text-secondary)', fontSize: '0.88rem', marginBottom: '1.35rem' }}>
              Saisissez votre adresse e-mail académique pour recevoir un lien de réinitialisation.
            </p>

            {error && (
              <div
                role="alert"
                style={{
                  padding: '0.7rem 0.9rem',
                  borderRadius: 'var(--radius-md)',
                  backgroundColor: 'var(--status-error-bg)',
                  color: 'var(--status-error)',
                  fontSize: '0.85rem',
                  marginBottom: '1rem',
                }}
              >
                {error}
              </div>
            )}

            <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '1.1rem' }}>
              <Input
                label="Adresse e-mail"
                type="email"
                placeholder="prenom.nom@lycee-monnet.fr"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
              />
              <Button type="submit" variant="primary" isLoading={isSubmitting} leftIcon={<Mail size={16} />}>
                Envoyer le lien
              </Button>
            </form>
          </>
        )}
      </div>
    </div>
  );
};
