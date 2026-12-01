
# Student Grade Management System (SGMS)

A web-based grade management application designed to help primary and secondary schools manage academic assessments, student grades, grade calculations, deliberations, and report cards.

Built with React, Laravel, and PostgreSQL, SGMS aims to simplify academic evaluation processes while ensuring data consistency, integrity, and secure access.

---

## Table of Contents

- [Project Overview](#project-overview)
- [Objectives](#objectives)
- [Key Features](#key-features)
- [Technology Stack](#technology-stack)
- [System Architecture](#system-architecture)
- [Project Structure](#project-structure)
- [Database](#database)
- [Getting Started](#getting-started)
- [API Testing](#api-testing)
- [Project Status](#project-status)
- [Security](#security)
- [Contributing](#contributing)
- [License](#license)

---

## Project Overview

The Student Grade Management System (SGMS) is an academic management application focused on the organization, processing, and monitoring of student academic performance.

The system is intended for primary and secondary educational institutions, including general and technical education programs.

It is designed to support different academic structures, assessment methods, grading scales, and evaluation requirements through a configurable approach.

SGMS is developed as an independent grade management module that can operate as a standalone application while allowing potential integration into a broader school management platform.

## Objectives

The main objectives of this project are to:

- Centralize student academic records and assessment results.
- Simplify the recording and management of student grades.
- Support different assessment types and grading scales.
- Automate academic average and performance calculations.
- Improve the organization of academic periods and school years.
- Support grade validation and deliberation workflows.
- Generate structured academic reports and report cards.
- Maintain data integrity and secure access to academic information.

## Key Features

The application is designed to support the following functional areas:

### Student Management
- Student records and personal information.
- Guardian information and relationships.
- Student enrollment management.

### Academic Structure
- Academic years and academic periods.
- Education levels and programs.
- Specializations and classes.
- Subjects and teacher assignments.

### Assessment and Grading
- Assessment types and assessment records.
- Student grade management.
- Configurable grading scales and subject coefficients.
- Grade validation and history tracking.

### Academic Evaluation
- Student average calculations.
- Academic performance statistics.
- Deliberation management and results.
- Report card generation.

### Authentication and Access Control
- Secure user authentication.
- Token-based API authentication using Laravel Sanctum.
- Protected API endpoints.
- Foundation for role-based access control.

*Note: These describe the intended functional scope. Refer to the project status section for implementation progress.*

## Technology Stack

| Layer | Technology |
|---|---|
| Frontend | React |
| Programming Language | JavaScript |
| Frontend Build Tool | Vite |
| Backend | PHP / Laravel |
| Backend Architecture | RESTful API |
| Database | PostgreSQL |
| API Authentication | Laravel Sanctum |
| API Testing | Postman |
| Version Control | Git |
| Repository Hosting | GitHub |

## System Architecture

SGMS follows a client-server architecture.

```text
        React Frontend
               |
               | HTTP / JSON
               |
               v
       Laravel REST API
               |
               | Eloquent ORM
               |
               v
          PostgreSQL
```

### Architecture Components

**Frontend — React**

Provides the user interface and communicates with the backend through HTTP requests.

**Backend — Laravel**

Handles business logic, request validation, authentication, authorization, and database operations.

**Database — PostgreSQL**

Stores academic information, student records, assessments, grades, and other application data.

## Project Structure

The repository is organized as follows:

```text
Student Grade Management Web-App/
│
├── backend/
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   └── Requests/
│   │   ├── Models/
│   │   └── Providers/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   ├── factories/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   ├── tests/
│   ├── .env.example
│   ├── composer.json
│   └── artisan
│
├── frontend/
│   ├── src/
│   ├── public/
│   ├── package.json
│   └── vite.config.js
│
├── docs/
│   ├── requirements/
│   ├── architecture/
│   ├── database/
│   ├── api/
│   └── decisions/
│
├── design/
│   ├── portfolio/
│   ├── university/
│   └── design-system/
│
├── tests/
│   └── postman/
│
├── .gitignore
└── README.md
```

## Database

The application uses PostgreSQL as its relational database management system.

Laravel migrations define the database schema and manage its evolution.

The database is designed around related entities, including:

- Users
- Students
- Guardians
- Enrollments
- Academic years
- Academic periods
- Classes
- Subjects
- Teachers
- Assessments
- Grades
- Deliberations
- Report cards

Refer to the `docs/database/` directory for database documentation and design materials.

## Getting Started

### Prerequisites

Before setting up the project, ensure that the following tools are installed:

- PHP 8.5 or a compatible supported version.
- Composer.
- PostgreSQL.
- Node.js and npm.
- Git.

### 1. Clone the repository

```bash
git clone <repository-url>
cd "Student Grade Management Web-App"
```

### 2. Backend Setup

Navigate to the backend directory:

```bash
cd backend
```

Install PHP dependencies:

```bash
composer install
```

Create your local environment file:

```bash
cp .env.example .env
```

On Windows PowerShell, you can instead use:

```powershell
Copy-Item .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

### 3. Configure PostgreSQL

Create a PostgreSQL database and update the database configuration in `backend/.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=your_database_name
DB_USERNAME=your_database_username
DB_PASSWORD=your_database_password
```

Use your own local database credentials.

### 4. Run Database Migrations

From the backend directory:

```bash
php artisan migrate
```

This creates the database tables defined by the project's migrations.

### 5. Start the Backend Server

```bash
php artisan serve
```

By default, the Laravel development server runs at:

```text
http://127.0.0.1:8000
```

### 6. Frontend Setup

Open another terminal and navigate to the frontend directory:

```bash
cd frontend
```

Install frontend dependencies:

```bash
npm install
```

Start the Vite development server:

```bash
npm run dev
```

Follow the URL displayed in your terminal to access the frontend.

*Note: Frontend setup and integration instructions may evolve as development progresses.*

## API Testing

Postman is used to test the Laravel REST API independently of the frontend.

The API currently includes authentication endpoints:

| Method | Endpoint | Description |
|---|---|---|
| POST | `/api/login` | Authenticate a user |
| GET | `/api/user` | Retrieve the authenticated user |
| POST | `/api/logout` | Revoke the current access token |

Protected endpoints require a valid Sanctum bearer token.

API testing collections will be maintained in:

```text
tests/postman/
```

## Project Status

SGMS is currently under active development.

### Implemented

- Initial PostgreSQL database schema.
- Laravel models for the main academic entities.
- Laravel Sanctum installation and configuration.
- Login endpoint.
- Protected user information endpoint.
- Logout endpoint.
- Authentication API testing with Postman.

### In Development

- Student management API.
- Additional academic management endpoints.
- Request validation and business logic.
- Frontend implementation and API integration.

### Planned

- Grade entry and management workflows.
- Automated academic calculations.
- Grade validation and deliberations.
- Report card generation.
- Academic statistics and dashboards.
- Role-based authorization.
- Notification capabilities.

## Security

Security is an important consideration throughout development.

The application uses Laravel Sanctum for token-based API authentication.

Sensitive configuration files, including `.env`, are excluded from version control.

Developers must configure their own environment variables and database credentials locally.

Never commit passwords, API tokens, private keys, or other sensitive credentials to the repository.

## Contributing

Contributions, suggestions, and feedback are welcome.

For significant changes, consider opening an issue first to discuss the proposed modification.

Please ensure that changes are tested before submitting them.

## License

The project's licensing terms have not yet been defined.
