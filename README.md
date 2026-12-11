# Student Grade Management System (SGMS)

**Système de gestion des notes et du suivi scolaire**

SGMS est une application web de gestion scolaire conçue pour les établissements d'enseignement primaire et secondaire. Elle permet de centraliser la gestion des élèves, des enseignants, des classes, des évaluations, des notes, des délibérations et des bulletins scolaires au sein d'une plateforme sécurisée.

L'application repose sur une architecture client-serveur composée d'une API REST développée avec Laravel et d'une interface utilisateur développée avec React.

Elle propose quatre espaces distincts : Administrateur, Enseignant, Élève et Parent/Tuteur, chacun disposant de fonctionnalités et de permissions adaptées à son rôle.

---

## Sommaire

- [Présentation du projet](#présentation-du-projet)
- [Fonctionnalités](#fonctionnalités)
  - [Espace Administrateur](#1-espace-administrateur)
  - [Espace Enseignant](#2-espace-enseignant)
  - [Espace Élève](#3-espace-élève)
  - [Espace Parent ou Tuteur](#4-espace-parent-ou-tuteur)
- [Circuit académique](#circuit-académique)
- [Architecture technique](#architecture-technique)
- [Structure du projet](#structure-du-projet)
- [Modèle de données](#modèle-de-données)
- [Sécurité](#sécurité)
- [Installation et configuration](#installation-et-configuration)
- [Exécution de l'application](#exécution-de-lapplication)
- [Tests](#tests)
- [Documentation de l'API](#documentation-de-lapi)
- [État du projet](#état-du-projet)

---

## Présentation du projet

La gestion scolaire implique de nombreuses opérations : inscriptions, affectations des enseignants, organisation des classes, évaluations, saisie et validation des notes, délibérations et publication des résultats.

SGMS vise à simplifier et sécuriser ces opérations en proposant un système centralisé dans lequel chaque acteur intervient selon ses responsabilités.

### Objectifs principaux

- Centraliser les informations scolaires et académiques.
- Faciliter la gestion des élèves, des enseignants et des responsables légaux.
- Automatiser le calcul des moyennes et des résultats scolaires.
- Assurer la traçabilité des modifications apportées aux notes.
- Organiser un circuit de validation des notes et des délibérations.
- Générer et publier les bulletins scolaires.
- Permettre aux élèves et à leurs responsables de consulter les informations scolaires autorisées.
- Garantir la confidentialité des données grâce à une gestion des rôles et des permissions.

---

## Fonctionnalités

### 1. Espace Administrateur

L'administrateur dispose des fonctionnalités de gestion et de supervision de l'ensemble de l'établissement.

#### Gestion des comptes et des utilisateurs

- Consultation des comptes utilisateurs.
- Validation ou rejet des demandes d'inscription.
- Activation et désactivation des comptes.
- Attribution des rôles : administrateur, enseignant, élève et parent/tuteur.
- Association d'un compte utilisateur à un profil scolaire existant.
- Modification et gestion des associations entre comptes et profils.

#### Gestion de la structure scolaire

- Gestion des années scolaires.
- Gestion des périodes académiques (trimestres ou semestres).
- Gestion des niveaux d'enseignement.
- Gestion des programmes et des filières.
- Gestion des spécialisations.
- Gestion des classes.
- Gestion des matières.
- Gestion des matières associées aux classes.
- Configuration des coefficients des matières.

#### Gestion du personnel et des élèves

- Création et modification des profils enseignants.
- Création et modification des profils élèves.
- Création et modification des profils parents/tuteurs.
- Gestion des relations entre élèves et parents/tuteurs.
- Gestion des inscriptions scolaires.
- Affectation des enseignants aux classes et aux matières.

#### Gestion des évaluations et des notes

- Configuration des barèmes de notation.
- Gestion des types d'évaluation.
- Création et gestion des évaluations.
- Définition des notes maximales et des coefficients.
- Consultation et gestion des notes.
- Consultation de l'historique des modifications des notes.
- Validation ou rejet des notes soumises par les enseignants.

#### Gestion des délibérations

- Consultation des propositions de résultats soumises par les enseignants.
- Acceptation ou rejet des propositions.
- Création et gestion des résultats officiels de délibération.
- Validation des résultats.
- Clôture des délibérations lorsque les conditions requises sont remplies.

#### Gestion des bulletins scolaires

- Génération des bulletins à partir des résultats officiels.
- Calcul des moyennes générales et des rangs.
- Consultation et modification des bulletins en brouillon.
- Ajout de commentaires et d'appréciations.
- Publication des bulletins scolaires.

---

### 2. Espace Enseignant

L'espace enseignant permet de gérer les activités pédagogiques liées aux classes et aux matières qui lui sont attribuées.

Fonctionnalités :

- Consultation des affectations pédagogiques.
- Consultation des classes et des élèves concernés.
- Consultation des inscriptions scolaires.
- Consultation des évaluations.
- Saisie des notes des élèves.
- Modification des notes selon les règles de gestion.
- Consultation de l'historique des notes.
- Soumission des notes pour validation administrative.
- Suivi de l'état de validation des notes.
- Création de propositions de résultats de délibération.
- Suivi des propositions soumises.
- Consultation des résultats et des bulletins accessibles.

---

### 3. Espace Élève

Chaque élève connecté dispose d'un espace personnel permettant de consulter ses informations scolaires.

Fonctionnalités :

- Consultation du profil personnel.
- Consultation des inscriptions scolaires.
- Consultation des informations de classe.
- Consultation des notes obtenues.
- Consultation des résultats officiels de délibération.
- Consultation des moyennes scolaires.
- Consultation des bulletins publiés.

Les élèves ne peuvent accéder qu'aux données associées à leur propre profil.

---

### 4. Espace Parent ou Tuteur

L'espace parent/tuteur permet de suivre la scolarité des élèves qui lui sont associés.

Fonctionnalités :

- Consultation de la liste des élèves associés au compte.
- Consultation du profil des élèves concernés.
- Consultation des inscriptions scolaires.
- Consultation des notes.
- Consultation des résultats officiels de délibération.
- Consultation des moyennes.
- Consultation des bulletins publiés.

L'accès est strictement limité aux élèves associés au parent ou tuteur connecté.

---

## Circuit académique

SGMS organise les opérations scolaires selon un circuit structuré afin de garantir la cohérence et la traçabilité des résultats.

### Déroulement général

1. **Inscription et approbation des comptes**
   - Un utilisateur soumet une demande d'inscription.
   - Le compte reste en attente de validation.
   - L'administrateur approuve ou rejette la demande.
   - En cas d'approbation, il attribue le rôle et associe le profil scolaire correspondant.

2. **Organisation de l'établissement**
   - Création des années scolaires et des périodes académiques.
   - Configuration des niveaux, classes et matières.
   - Création des profils des élèves et enseignants.
   - Gestion des inscriptions et des affectations pédagogiques.

3. **Création des évaluations**
   - L'administrateur configure les barèmes et les types d'évaluation.
   - Les évaluations sont créées pour les classes, matières et périodes concernées.

4. **Saisie des notes**
   - Les enseignants saisissent les notes des élèves.
   - Les modifications importantes sont tracées dans l'historique des notes.

5. **Validation des notes**
   - Les enseignants soumettent les notes à validation.
   - L'administrateur examine et approuve ou rejette les soumissions.

6. **Délibérations**
   - Les enseignants soumettent leurs propositions de résultats.
   - L'administrateur examine les propositions.
   - Les résultats officiels sont créés et validés.

7. **Clôture des délibérations**
   - Une délibération ne peut être clôturée tant que les conditions de validation requises ne sont pas satisfaites.

8. **Génération et publication des bulletins**
   - Les bulletins sont générés à partir des résultats officiels.
   - Les moyennes et les rangs sont calculés.
   - L'administrateur vérifie et publie les bulletins.

9. **Consultation des résultats**
   - Les élèves et leurs parents/tuteurs consultent les résultats et les bulletins publiés depuis leurs espaces respectifs.

---

## Architecture technique

Le projet utilise une architecture séparant clairement le frontend, le backend et la base de données.

### Technologies utilisées

| Composant | Technologies |
|---|---|
| Interface utilisateur | React 18, JavaScript |
| Outil de développement frontend | Vite 6 |
| Styles | Tailwind CSS 3 |
| Navigation | React Router 7 |
| Requêtes HTTP | Axios |
| Gestion des données | TanStack Query |
| Internationalisation | i18next, react-i18next |
| Backend | PHP 8.3+, Laravel 13 |
| API | API REST |
| Authentification API | Laravel Sanctum |
| ORM | Eloquent |
| Base de données | PostgreSQL |
| Tests backend | PHPUnit, Laravel Testing |
| Tests frontend | Playwright |
| Gestion de versions | Git, GitHub |

### Communication entre les composants

- Le frontend React communique avec le backend Laravel via des requêtes HTTP.
- Le backend expose les fonctionnalités sous forme d'API REST.
- Laravel Sanctum assure l'authentification par jetons.
- Eloquent gère les interactions avec PostgreSQL.
- Les règles métier sont principalement centralisées dans les services backend.

---

## Structure du projet

```text
Student Grade Management Web-App/
│
├── backend/
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   └── Api/
│   │   │   │       ├── Guardian/
│   │   │   │       ├── Student/
│   │   │   │       └── Teacher/
│   │   │   ├── Middleware/
│   │   │   └── Requests/
│   │   ├── Models/
│   │   ├── Providers/
│   │   ├── Services/
│   │   └── Support/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── public/
│   ├── resources/
│   ├── routes/
│   ├── tests/
│   │   ├── Feature/
│   │   └── Unit/
│   ├── artisan
│   └── composer.json
│
├── frontend/
│   ├── src/
│   │   ├── assets/
│   │   ├── components/
│   │   ├── features/
│   │   ├── hooks/
│   │   ├── layouts/
│   │   ├── pages/
│   │   └── services/
│   ├── tests/
│   ├── API_COVERAGE.md
│   ├── package.json
│   └── vite.config.js
│
├── design/
│
├── docs/
│   ├── BACKEND_ENHANCEMENT_PROPOSAL.md
│   ├── FRONTEND_API_INTEGRATION.md
│   └── FRONTEND_IMPLEMENTATION_PLAN.md
│
├── tests/
│
├── .gitignore
└── README.md
```

*Cette représentation présente les principaux dossiers et composants du projet. Les fichiers de dépendances et les fichiers générés ne sont pas inclus.*

---

## Modèle de données

La base de données repose sur plusieurs entités interconnectées permettant de gérer les opérations scolaires.

### Utilisateurs et profils

- `users`
- `students`
- `teachers`
- `guardians`
- `student_guardians`

### Organisation scolaire

- `academic_years`
- `academic_periods`
- `education_levels`
- `education_programs`
- `specializations`
- `school_classes`
- `subjects`
- `class_subjects`
- `enrollments`
- `teacher_assignments`

### Évaluations et notes

- `assessment_types`
- `grading_scales`
- `assessments`
- `grades`
- `grade_histories`
- `grade_validations`

### Délibérations et bulletins

- `deliberations`
- `deliberation_results`
- `report_cards`
- `report_card_items`

Les relations entre ces entités assurent la cohérence des données et permettent de suivre le parcours scolaire des élèves.

---

## Sécurité

La sécurité constitue un élément essentiel de l'application.

Les mécanismes mis en place comprennent notamment :

- Authentification avec Laravel Sanctum.
- Gestion des rôles : `ADMIN`, `TEACHER`, `STUDENT`, `GUARDIAN`.
- Validation des comptes avant l'accès aux fonctionnalités protégées.
- Contrôle de l'état actif ou inactif des comptes.
- Protection des routes selon les rôles.
- Validation des données reçues par l'API avec les Form Requests Laravel.
- Vérification des associations entre les utilisateurs et leurs profils scolaires.
- Restriction de l'accès aux données des élèves selon le compte connecté.
- Traçabilité des modifications des notes.
- Utilisation de transactions pour les opérations métier sensibles.
- Protection contre les modifications non autorisées des résultats officiels.

Les identifiants et les paramètres sensibles doivent être conservés dans les fichiers d'environnement et ne doivent jamais être publiés dans le dépôt Git.

---

## Installation et configuration

### Prérequis

Avant de commencer, assurez-vous de disposer des outils suivants :

- PHP 8.3 ou version supérieure.
- Composer.
- Node.js et npm.
- PostgreSQL.
- Git.

### 1. Cloner le projet

```bash
git clone https://github.com/daemonlabs-pixel/Grade-Management-Web-App.git

cd Grade-Management-Web-App
```

### 2. Configuration du backend

Accédez au dossier backend :

```bash
cd backend
```

Installez les dépendances PHP :

```bash
composer install
```

Créez le fichier d'environnement :

```bash
cp .env.example .env
```

Sous Windows PowerShell, vous pouvez utiliser :

```powershell
Copy-Item .env.example .env
```

Générez la clé de l'application :

```bash
php artisan key:generate
```

### 3. Configuration de la base de données

Dans le fichier `backend/.env`, configurez les paramètres de connexion PostgreSQL :

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sgms
DB_USERNAME=postgres
DB_PASSWORD=votre_mot_de_passe
```

Créez au préalable une base de données PostgreSQL correspondant au nom configuré.

### 4. Configuration du compte administrateur initial

Configurez les variables suivantes dans `backend/.env` :

```env
ADMIN_NAME="Administrateur SGMS"
ADMIN_EMAIL="admin@example.com"
ADMIN_PASSWORD="VotreMotDePasseSecurise"
```

Exécutez ensuite le seeder administrateur :

```bash
php artisan db:seed --class=AdminUserSeeder
```

Ce seeder permet de créer le compte administrateur initial.

### 5. Exécuter les migrations

```bash
php artisan migrate
```

Pour créer les tables de la base de données.

### 6. Démarrer le backend

```bash
php artisan serve
```

Par défaut, l'API est accessible à l'adresse :

```text
http://127.0.0.1:8000
```

### 7. Configuration du frontend

Ouvrez un second terminal et accédez au dossier frontend :

```bash
cd frontend
```

Installez les dépendances :

```bash
npm install
```

Démarrez le serveur de développement :

```bash
npm run dev
```

Par défaut, l'interface est accessible à l'adresse :

```text
http://localhost:5173
```

---

## Exécution de l'application

Pour utiliser l'application en environnement local, les deux serveurs doivent fonctionner simultanément :

| Composant | Commande | Adresse |
|---|---|---|
| Backend Laravel | `php artisan serve` | `http://127.0.0.1:8000` |
| Frontend React | `npm run dev` | `http://localhost:5173` |

Vérifiez également que la configuration de l'URL de l'API dans le frontend correspond à l'adresse du backend.

---

## Tests

Le projet comprend des tests backend et frontend afin de vérifier le fonctionnement des fonctionnalités et de limiter les régressions.

### Tests backend

Depuis le dossier `backend` :

```bash
php artisan test
```

Les tests couvrent notamment :

- Les opérations CRUD.
- L'authentification et la sécurité des comptes.
- Les permissions selon les rôles.
- Les inscriptions et affectations.
- La gestion des notes et leur historique.
- La validation des notes.
- Les délibérations et les résultats officiels.
- La génération et la publication des bulletins.
- Les accès des espaces élève, enseignant et parent/tuteur.

### Tests frontend

Depuis le dossier `frontend` :

```bash
npm run build
```

Pour vérifier la compilation de production.

Pour exécuter les tests Playwright :

```bash
npm run test:routes
```

Les tests frontend couvrent notamment la navigation, les accès selon les rôles et plusieurs parcours fonctionnels de l'application.

---

## Documentation de l'API

La documentation complémentaire relative à l'intégration frontend et aux endpoints de l'API est disponible dans :

```text
frontend/API_COVERAGE.md
```

D'autres documents techniques sont disponibles dans le dossier `docs/` :

- `BACKEND_ENHANCEMENT_PROPOSAL.md`
- `FRONTEND_API_INTEGRATION.md`
- `FRONTEND_IMPLEMENTATION_PLAN.md`

---

## État du projet

Les principales fonctionnalités du système ont été développées et le parcours académique principal a été testé de bout en bout.

Les quatre espaces utilisateurs sont opérationnels :

- Administrateur
- Enseignant
- Élève
- Parent/Tuteur

Le parcours complet testé comprend :

- Inscription et approbation des comptes.
- Association des comptes aux profils scolaires.
- Organisation des classes et affectations.
- Création des évaluations.
- Saisie et validation des notes.
- Soumission et validation des propositions de délibération.
- Création des résultats officiels.
- Génération et publication des bulletins.
- Consultation des résultats par les élèves et leurs parents/tuteurs.

---

## Auteur et contribution

Ce projet a été développé dans le cadre d'un projet de gestion scolaire.

Les contributions, suggestions et signalements de problèmes sont les bienvenus.

Pour toute contribution :

1. Créez une branche dédiée.
2. Effectuez vos modifications.
3. Vérifiez que les tests concernés passent.
4. Soumettez une Pull Request avec une description claire des changements.

---

## Licence

Aucune licence open source n'est actuellement spécifiée pour ce projet.