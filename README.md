# Student Grade Management System (SGMS)

**Système de gestion des notes et du suivi scolaire**

SGMS est une application web de gestion scolaire conçue pour les établissements d'enseignement primaire et secondaire. Elle permet de centraliser la gestion des élèves, des enseignants, des classes, des évaluations, des notes, des délibérations et des bulletins scolaires au sein d'une plateforme sécurisée.

L'application repose sur une architecture client-serveur composée de :
- Une API REST développée avec Laravel.
- Une interface utilisateur développée avec React.
- Une base de données PostgreSQL.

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
- [Contribution](#contribution)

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

**1. Inscription et approbation des comptes**

- Un utilisateur soumet une demande d'inscription.
- Le compte reste en attente de validation.
- L'administrateur approuve ou rejette la demande.
- En cas d'approbation, il attribue le rôle et associe le profil scolaire correspondant.

**2. Organisation de l'établissement**

- Création des années scolaires et des périodes académiques.
- Configuration des niveaux, classes et matières.
- Création des profils des élèves et enseignants.
- Gestion des inscriptions et des affectations pédagogiques.

**3. Création des évaluations**

- L'administrateur configure les barèmes et les types d'évaluation.
- Les évaluations sont créées pour les classes, matières et périodes concernées.

**4. Saisie des notes**

- Les enseignants saisissent les notes des élèves.
- Les modifications importantes sont tracées dans l'historique des notes.

**5. Validation des notes**

- Les enseignants soumettent les notes à validation.
- L'administrateur examine et approuve ou rejette les soumissions.

**6. Délibérations**

- Les enseignants soumettent leurs propositions de résultats.
- L'administrateur examine les propositions.
- Les résultats officiels sont créés et validés.

**7. Clôture des délibérations**

- Une délibération ne peut être clôturée tant que les conditions de validation requises ne sont pas satisfaites.

**8. Génération et publication des bulletins**

- Les bulletins sont générés à partir des résultats officiels.
- Les moyennes et les rangs sont calculés.
- L'administrateur vérifie et publie les bulletins.

**9. Consultation des résultats**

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
- Axios gère les requêtes HTTP et transmet automatiquement le jeton d'authentification lorsqu'un utilisateur est connecté.

---

## Structure du projet

Le dépôt est organisé en deux applications principales : le backend Laravel et le frontend React.

```text
Project-3-grade-management/
│
├── backend/
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   ├── Middleware/
│   │   │   └── Requests/
│   │   ├── Models/
│   │   ├── Providers/
│   │   ├── Services/
│   │   └── Support/
│   │
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   └── seeders/
│   │       ├── AdminUserSeeder.php
│   │       └── DatabaseSeeder.php
│   ├── public/
│   ├── resources/
│   ├── routes/
│   ├── tests/
│   │   ├── Feature/
│   │   └── Unit/
│   ├── artisan
│   ├── composer.json
│   └── .env.example
│
├── frontend/
│   ├── public/
│   ├── src/
│   │   ├── assets/
│   │   ├── services/
│   │   ├── App.jsx
│   │   ├── AuthContext.jsx
│   │   ├── ResourcePage.jsx
│   │   ├── api.js
│   │   ├── components.jsx
│   │   ├── i18n.js
│   │   └── main.jsx
│   ├── tests/
│   ├── API_COVERAGE.md
│   ├── package.json
│   └── vite.config.js
│
├── .gitignore
└── README.md
```

*Cette représentation présente les principaux dossiers et fichiers. Certains fichiers de configuration et fichiers générés ne sont pas représentés.*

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

Clonez le dépôt de l'école :

```bash
git clone https://github.com/loth12/Project-3-grade-management.git
```

Accédez au dossier du projet :

```bash
cd Project-3-grade-management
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

Sous Windows PowerShell, utilisez :

```powershell
Copy-Item .env.example .env
```

Générez la clé de l'application :

```bash
php artisan key:generate
```

### 3. Configuration de la base de données

Créez une base de données PostgreSQL locale, par exemple :

```text
sgms_dev
```

Ouvrez ensuite le fichier `backend/.env` et configurez les paramètres de connexion :

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=sgms_dev
DB_USERNAME=postgres
DB_PASSWORD=votre_mot_de_passe
```

Adaptez les paramètres à votre installation PostgreSQL.

### 4. Configuration du compte administrateur initial

**Cette étape est obligatoire lors de la première installation.**

Le projet utilise `AdminUserSeeder.php` pour créer le premier compte administrateur.

Dans le fichier `backend/.env`, ajoutez les trois variables suivantes :

```env
ADMIN_NAME="Administrateur SGMS"
ADMIN_EMAIL="admin@example.com"
ADMIN_PASSWORD="VotreMotDePasseSecurise"
```

Remplacez ces valeurs par les informations souhaitées.

Le seeder vérifie que les trois variables sont renseignées. Si une information manque, la création du compte échoue.

Le compte initial est automatiquement créé avec :

- Le rôle `ADMIN`.
- Le statut `APPROVED`.
- Le compte activé.

Le seeder utilise `firstOrCreate` : si un utilisateur existe déjà avec l'adresse e-mail indiquée, ses informations ne sont pas écrasées.

**Important :** conservez votre mot de passe administrateur dans un endroit sécurisé et ne partagez jamais votre fichier `.env`.

### 5. Exécuter les migrations et créer l'administrateur

Assurez-vous que PostgreSQL fonctionne et que la base de données existe.

Depuis le dossier `backend`, exécutez d'abord :

```bash
php artisan migrate
```

Cette commande crée les tables nécessaires dans la base de données.

Créez ensuite le compte administrateur :

```bash
php artisan db:seed
```

Cette commande exécute `DatabaseSeeder`, qui appelle automatiquement `AdminUserSeeder`.

Vous pouvez maintenant utiliser les identifiants définis dans votre fichier `.env` pour vous connecter à l'application.

### 6. Configuration du frontend

Ouvrez un deuxième terminal.

Depuis la racine du projet :

```bash
cd frontend
```

Installez les dépendances :

```bash
npm install
```

Le frontend utilise la variable `VITE_API_BASE_URL` pour configurer l'adresse de l'API. Par défaut, il utilise `/api`.

Si votre environnement nécessite une adresse API explicite, vous pouvez définir cette variable dans un fichier `.env` du frontend :

```env
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

### 7. Démarrer les applications

Depuis le dossier `frontend`, démarrez le serveur de développement :

```bash
npm run dev
```

Dans le terminal du backend, démarrez Laravel :

```bash
php artisan serve
```

---

## Exécution de l'application

Pour utiliser l'application en environnement local, les deux serveurs doivent fonctionner simultanément.

| Composant | Commande | Adresse par défaut |
|---|---|---|
| Backend Laravel | `php artisan serve` | `http://127.0.0.1:8000` |
| Frontend React | `npm run dev` | `http://localhost:5173` |

Ouvrez l'adresse suivante dans votre navigateur :

```text
http://localhost:5173
```

Connectez-vous avec le compte administrateur créé pendant l'installation.

### Fonctionnement des comptes utilisateurs

Les utilisateurs peuvent soumettre une demande d'inscription depuis l'application.

Un nouveau compte reste en attente d'approbation. L'administrateur doit ensuite :

1. Consulter la demande.
2. Approuver ou rejeter le compte.
3. Attribuer le rôle correspondant.
4. Associer le compte au profil scolaire approprié lorsque nécessaire.
5. S'assurer que le compte est activé.

Les utilisateurs dont les comptes sont en attente, rejetés ou désactivés ne peuvent pas accéder aux fonctionnalités protégées.

### Base de données de développement pour les membres de l'équipe

Chaque membre de l'équipe qui souhaite exécuter le projet localement doit disposer de sa propre base de données PostgreSQL.

Chaque développeur doit donc :

- Installer et configurer PostgreSQL.
- Créer sa propre base de données.
- Configurer son propre fichier `backend/.env`.
- Générer sa propre clé d'application.
- Exécuter les migrations.
- Créer son compte administrateur initial.

Les données locales ne sont pas automatiquement partagées entre les membres de l'équipe.

**Important :** cette séparation concerne les environnements de développement locaux. Dans un environnement de production, les utilisateurs d'un même établissement doivent accéder à la base de données centrale de leur établissement.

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

Depuis le dossier `frontend`, exécutez :

```bash
npm run build
```

Cette commande vérifie la compilation de production du frontend.

Le projet contient également des tests automatisés Playwright dans le dossier `frontend/tests/`, notamment pour vérifier la navigation et certains parcours fonctionnels.

---

## Documentation de l'API

La documentation complémentaire relative à l'intégration frontend et aux endpoints de l'API est disponible dans :

```text
frontend/API_COVERAGE.md
```

Ce document permet notamment de consulter la couverture des endpoints utilisés par le frontend.

Pour comprendre ou modifier les fonctionnalités, consultez également les dossiers :

```text
backend/app/Http/Controllers/
backend/app/Services/
backend/app/Models/
backend/routes/
frontend/src/
```

---

## État du projet

Les principales fonctionnalités du système ont été développées et le parcours académique principal a été testé de bout en bout.

Les quatre espaces utilisateurs sont opérationnels :

- Administrateur.
- Enseignant.
- Élève.
- Parent/Tuteur.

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

## Contribution

Les contributions, suggestions et signalements de problèmes sont les bienvenus.

Pour contribuer au projet :

1. Récupérez la dernière version de la branche principale.
2. Créez une branche dédiée à votre travail.
3. Effectuez vos modifications.
4. Vérifiez que les tests concernés passent.
5. Soumettez vos modifications selon le processus de collaboration défini par l'équipe.

Veillez à ne jamais publier vos fichiers `.env`, vos mots de passe ou d'autres informations sensibles dans le dépôt Git.