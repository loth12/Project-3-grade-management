import React, { useEffect, useState } from 'react';
import { Save } from 'lucide-react';
import { useAuth } from '../../contexts/AuthContext';
import { useTheme } from '../../contexts/ThemeContext';
import { useToast } from '../../contexts/ToastContext';
import { settingsService } from '../../services/academicService';
import { authService } from '../../services/authService';
import { SchoolSettings } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { PageHeader } from '../../components/ui/DataDisplay';
import { Avatar } from '../../components/ui/Feedback';
import { Checkbox, FormSection, Input, PasswordInput } from '../../components/ui/FormControls';

export const ProfileSettingsPage: React.FC = () => {
  const { user, refreshUser } = useAuth();
  const { theme, setTheme } = useTheme();
  const { showToast } = useToast();

  const isAdmin = user?.role === 'ADMIN';

  const [profile, setProfile] = useState({
    firstName: user?.firstName ?? '',
    lastName: user?.lastName ?? '',
    email: user?.email ?? '',
    phone: user?.phone ?? '',
  });
  const [passwords, setPasswords] = useState({ current: '', next: '', confirm: '' });
  const [notifPrefs, setNotifPrefs] = useState({ email: true, gradeAlerts: true, reportCards: true });
  const [schoolSettings, setSchoolSettings] = useState<SchoolSettings | null>(null);

  useEffect(() => {
    if (isAdmin) {
      settingsService.getSettings().then(setSchoolSettings);
    }
  }, [isAdmin]);

  const handleSaveProfile = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!user) return;
    await authService.updateProfile(user.id, profile);
    await refreshUser();
    showToast('Profil mis à jour', 'success');
  };

  const handleChangePassword = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!user) return;
    if (passwords.next !== passwords.confirm) {
      showToast('Les mots de passe ne correspondent pas', 'error');
      return;
    }
    try {
      await authService.changePassword(user.id, passwords.current, passwords.next);
      setPasswords({ current: '', next: '', confirm: '' });
      showToast('Mot de passe modifié', 'success');
    } catch (err) {
      showToast('Erreur', 'error', err instanceof Error ? err.message : 'Vérifiez votre saisie.');
    }
  };

  const handleSaveSchool = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!schoolSettings) return;
    await settingsService.updateSettings(schoolSettings);
    showToast('Paramètres de l’établissement enregistrés', 'success');
  };

  return (
    <div>
      <PageHeader
        title={isAdmin ? 'Profil & Paramètres système' : 'Mon profil & préférences'}
        subtitle="Gérez vos informations personnelles, votre sécurité et vos préférences d’affichage"
      />

      <FormSection title="Informations personnelles" description="Identité associée à votre compte académique">
        <div style={{ display: 'flex', alignItems: 'center', gap: '1rem', marginBottom: '1.25rem' }}>
          <Avatar firstName={profile.firstName || 'U'} lastName={profile.lastName || 'S'} size={54} />
          <div>
            <div style={{ fontWeight: 700, fontSize: '1.05rem' }}>
              {profile.firstName} {profile.lastName}
            </div>
            <div style={{ fontSize: '0.84rem', color: 'var(--text-secondary)' }}>{profile.email}</div>
          </div>
        </div>

        <form onSubmit={handleSaveProfile} style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '1rem' }}>
          <Input label="Prénom" value={profile.firstName} onChange={(e) => setProfile({ ...profile, firstName: e.target.value })} required />
          <Input label="Nom" value={profile.lastName} onChange={(e) => setProfile({ ...profile, lastName: e.target.value })} required />
          <Input label="E-mail" type="email" value={profile.email} onChange={(e) => setProfile({ ...profile, email: e.target.value })} required />
          <Input label="Téléphone" value={profile.phone} onChange={(e) => setProfile({ ...profile, phone: e.target.value })} />
          <div style={{ gridColumn: '1 / -1' }}>
            <Button type="submit" variant="primary" leftIcon={<Save size={15} />}>
              Enregistrer le profil
            </Button>
          </div>
        </form>
      </FormSection>

      <div className="grid-2">
        <FormSection title="Sécurité du compte" description="Modifier votre mot de passe">
          <form onSubmit={handleChangePassword} style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
            <PasswordInput label="Mot de passe actuel" value={passwords.current} onChange={(e) => setPasswords({ ...passwords, current: e.target.value })} required />
            <PasswordInput label="Nouveau mot de passe" value={passwords.next} onChange={(e) => setPasswords({ ...passwords, next: e.target.value })} required />
            <PasswordInput label="Confirmer le nouveau mot de passe" value={passwords.confirm} onChange={(e) => setPasswords({ ...passwords, confirm: e.target.value })} required />
            <div>
              <Button type="submit" variant="secondary">Mettre à jour le mot de passe</Button>
            </div>
          </form>
        </FormSection>

        <FormSection title="Apparence & Notifications" description="Personnalisez votre confort de lecture">
          <div style={{ display: 'flex', flexDirection: 'column', gap: '1rem' }}>
            <div style={{ display: 'flex', gap: '0.75rem' }}>
              <Button variant={theme === 'dark' ? 'primary' : 'secondary'} onClick={() => setTheme('dark')}>
                Mode Sombre
              </Button>
              <Button variant={theme === 'light' ? 'primary' : 'secondary'} onClick={() => setTheme('light')}>
                Mode Clair
              </Button>
            </div>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '0.6rem', paddingTop: '0.5rem' }}>
              <Checkbox
                label="Recevoir les notifications par e-mail"
                checked={notifPrefs.email}
                onChange={(e) => setNotifPrefs({ ...notifPrefs, email: e.target.checked })}
              />
              <Checkbox
                label="Alertes de validation des notes"
                checked={notifPrefs.gradeAlerts}
                onChange={(e) => setNotifPrefs({ ...notifPrefs, gradeAlerts: e.target.checked })}
              />
              <Checkbox
                label="Notifications de nouveaux bulletins"
                checked={notifPrefs.reportCards}
                onChange={(e) => setNotifPrefs({ ...notifPrefs, reportCards: e.target.checked })}
              />
            </div>
          </div>
        </FormSection>
      </div>

      {isAdmin && schoolSettings && (
        <FormSection title="Paramètres généraux de l’établissement" description="Configuration institutionnelle réservée à la direction">
          <form onSubmit={handleSaveSchool} style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '1rem' }}>
            <Input label="Nom de l’établissement" value={schoolSettings.schoolName} onChange={(e) => setSchoolSettings({ ...schoolSettings, schoolName: e.target.value })} />
            <Input label="Devise" value={schoolSettings.schoolMotto} onChange={(e) => setSchoolSettings({ ...schoolSettings, schoolMotto: e.target.value })} />
            <Input label="Adresse" value={schoolSettings.address} onChange={(e) => setSchoolSettings({ ...schoolSettings, address: e.target.value })} />
            <Input label="Moyenne de passage (/20)" type="number" step="0.5" value={schoolSettings.passingAverage} onChange={(e) => setSchoolSettings({ ...schoolSettings, passingAverage: Number(e.target.value) })} />
            <div style={{ gridColumn: '1 / -1' }}>
              <Checkbox
                label="Afficher le classement des élèves sur les bulletins et résultats"
                checked={schoolSettings.rankingEnabled}
                onChange={(e) => setSchoolSettings({ ...schoolSettings, rankingEnabled: e.target.checked })}
              />
            </div>
            <div style={{ gridColumn: '1 / -1' }}>
              <Button type="submit" variant="primary" leftIcon={<Save size={15} />}>
                Enregistrer les paramètres système
              </Button>
            </div>
          </form>
        </FormSection>
      )}
    </div>
  );
};
