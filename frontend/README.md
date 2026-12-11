# SGMS – Application Frontend

Cette application React constitue l'interface utilisateur du **Student Grade Management System (SGMS)**. Elle communique avec l'API REST développée avec Laravel, accessible sous le préfixe `/api`.

## Prérequis

- Node.js et npm.
- Le backend Laravel installé et configuré.
- Le serveur backend accessible à l'adresse `http://127.0.0.1:8000`.

## Installation et démarrage

Depuis ce dossier (`frontend/`) :

```bash
npm install
npm run dev
```

L'application est accessible par défaut à l'adresse :

```text
http://localhost:5173
```

Le serveur backend doit être démarré séparément depuis le dossier `backend/` :

```bash
php artisan serve
```

## Configuration de l'API

Vite configure par défaut un proxy permettant de rediriger les requêtes `/api` vers le backend Laravel.

Deux variables d'environnement permettent de personnaliser cette configuration :

| Variable | Description |
|---|---|
| `VITE_BACKEND_URL` | Modifie l'adresse cible du proxy Vite. |
| `VITE_API_BASE_URL` | Modifie l'adresse de base utilisée par le frontend pour communiquer avec l'API. |

Par défaut, le backend est accessible à l'adresse `http://127.0.0.1:8000`.

## Compte administrateur initial

L'application ne propose pas d'inscription publique pour les administrateurs.

Pour créer le premier compte administrateur :

1. Configurer les variables suivantes dans le fichier `backend/.env` :

```env
ADMIN_NAME="Administrateur SGMS"
ADMIN_EMAIL="admin@example.com"
ADMIN_PASSWORD="VotreMotDePasseSecurise"
```

2. Depuis le dossier `backend/`, exécuter :

```bash
php artisan db:seed
```

Le `AdminUserSeeder` crée un compte administrateur avec le rôle `ADMIN`, approuvé et actif, si l'adresse e-mail configurée n'existe pas déjà.

Le mot de passe est automatiquement haché. Le seeder ne remplace pas les informations d'un compte existant.

Il suffit ensuite de se connecter depuis la page de connexion du frontend avec les identifiants configurés.

**Important :** les identifiants administrateur doivent rester dans le fichier d'environnement du backend. Ne jamais les placer dans les variables d'environnement du frontend ou dans le code source.

## Inscription publique et approbation des comptes

L'inscription publique est réservée aux comptes ordinaires.

Lorsqu'un utilisateur s'inscrit :

- Son compte est créé avec le statut `PENDING`.
- Son rôle reste initialement `NULL`.
- Aucun profil élève, enseignant ou parent/tuteur n'est créé automatiquement.

L'administrateur doit ensuite approuver le compte, lui attribuer un rôle et l'associer à un profil scolaire existant depuis la gestion des comptes utilisateurs.

L'accès à l'espace correspondant devient disponible une fois ces opérations effectuées.

## Documentation de l'API

- [Inventaire de couverture de l'API](./API_COVERAGE.md) : correspondance entre les routes implémentées et les écrans frontend.
- [Documentation de l'intégration frontend/API](../docs/FRONTEND_API_INTEGRATION.md) : validation des requêtes, formats des réponses, filtres et règles d'autorisation.

## Commandes disponibles

| Commande | Description |
|---|---|
| `npm install` | Installation des dépendances. |
| `npm run dev` | Démarrage du serveur de développement. |
| `npm run build` | Génération du bundle de production. |
| `npm run preview` | Prévisualisation du bundle de production. |
| `npm run test:routes` | Exécution des tests frontend avec Playwright. |