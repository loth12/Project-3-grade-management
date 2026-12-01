import React, { useCallback, useEffect, useState } from 'react';
import { Bell, CheckCheck } from 'lucide-react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../contexts/AuthContext';
import { useToast } from '../../contexts/ToastContext';
import { notificationService } from '../../services/evaluationService';
import { Notification } from '../../types/domain';
import { Button } from '../../components/ui/Button';
import { PageHeader } from '../../components/ui/DataDisplay';
import { Badge, EmptyState, ErrorState, LoadingState } from '../../components/ui/Feedback';

export const NotificationsPage: React.FC = () => {
  const { user } = useAuth();
  const { showToast } = useToast();
  const navigate = useNavigate();

  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const loadData = useCallback(async () => {
    if (!user) return;
    setIsLoading(true);
    setError(null);
    try {
      const list = await notificationService.getNotifications(user.role);
      setNotifications(list);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur de chargement.');
    } finally {
      setIsLoading(false);
    }
  }, [user]);

  useEffect(() => {
    loadData();
  }, [loadData]);

  const handleMarkAllRead = async () => {
    if (!user) return;
    await notificationService.markAllAsRead(user.role);
    setNotifications((prev) => prev.map((n) => ({ ...n, isRead: true })));
    showToast('Toutes les notifications ont été marquées comme lues', 'success');
  };

  if (isLoading) return <LoadingState />;
  if (error) return <ErrorState message={error} onRetry={loadData} />;

  return (
    <div>
      <PageHeader
        title="Notifications"
        subtitle="Alertes de validation, bulletins et annonces académiques"
        actions={
          notifications.some((n) => !n.isRead) && (
            <Button variant="secondary" leftIcon={<CheckCheck size={16} />} onClick={handleMarkAllRead}>
              Tout marquer comme lu
            </Button>
          )
        }
      />

      {notifications.length === 0 ? (
        <EmptyState title="Aucune notification" description="Vous êtes à jour." />
      ) : (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '0.75rem' }}>
          {notifications.map((n) => (
            <div
              key={n.id}
              className="card"
              style={{
                borderLeft: n.isRead ? '1px solid var(--border-subtle)' : '4px solid var(--accent-primary)',
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                gap: '1rem',
                flexWrap: 'wrap',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'flex-start', gap: '0.85rem' }}>
                <div className="stat-card-icon" style={{ backgroundColor: 'var(--bg-elevated)', color: 'var(--accent-primary)' }}>
                  <Bell size={18} />
                </div>
                <div>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '0.5rem' }}>
                    <strong>{n.title}</strong>
                    {!n.isRead && <Badge variant="secondary">Nouveau</Badge>}
                  </div>
                  <p style={{ fontSize: '0.88rem', color: 'var(--text-secondary)', marginTop: 4 }}>
                    {n.message}
                  </p>
                  <span style={{ fontSize: '0.76rem', color: 'var(--text-muted)' }}>
                    {new Date(n.createdAt).toLocaleString('fr-FR')}
                  </span>
                </div>
              </div>

              {n.targetRoute && (
                <Button
                  variant="secondary"
                  size="sm"
                  onClick={async () => {
                    await notificationService.markAsRead(n.id);
                    navigate(n.targetRoute!);
                  }}
                >
                  Ouvrir
                </Button>
              )}
            </div>
          ))}
        </div>
      )}
    </div>
  );
};
