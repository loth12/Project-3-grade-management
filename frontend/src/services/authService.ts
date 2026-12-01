import { Parent, Student, Teacher, User, UserRole } from '../types/domain';
import { delay, generateId, getDb } from './apiAdapter';

const SESSION_STORAGE_KEY = 'gs_auth_session_v1';

// Development-only invitation codes (enforced by backend in production)
const DEV_INVITATION_CODES: Partial<Record<UserRole, string>> = {
  TEACHER: 'ENS-MONNET-2026',
  ADMIN: 'ADM-MONNET-2026',
};

export interface LoginCredentials {
  identifier: string;
  password: string;
  rememberMe?: boolean;
}

export function isValidMatricule(value: string): boolean {
  const trimmed = value.trim();
  return /^[A-Za-z0-9-_]{4,32}$/.test(trimmed);
}

export interface RegisterPayload {
  role: UserRole;
  firstName: string;
  lastName: string;
  email: string;
  phone?: string;
  password: string;
  confirmPassword: string;
  // Role-specific fields
  invitationCode?: string;
  specialty?: string;
  matricule?: string;
  childMatricules?: string[];
  profession?: string;
  address?: string;
}

export interface AuthSession {
  user: User;
  token: string;
  expiresAt: number;
}

export const ROLE_DEFAULT_ROUTES: Record<UserRole, string> = {
  ADMIN: '/admin/dashboard',
  TEACHER: '/teacher/dashboard',
  STUDENT: '/student/dashboard',
  PARENT: '/parent/dashboard',
};

function readStoredSession(): AuthSession | null {
  try {
    const raw =
      localStorage.getItem(SESSION_STORAGE_KEY) ||
      sessionStorage.getItem(SESSION_STORAGE_KEY);
    if (!raw) return null;
    const parsed = JSON.parse(raw) as AuthSession;
    if (parsed.expiresAt < Date.now()) {
      localStorage.removeItem(SESSION_STORAGE_KEY);
      sessionStorage.removeItem(SESSION_STORAGE_KEY);
      return null;
    }
    return parsed;
  } catch {
    return null;
  }
}

function writeStoredSession(session: AuthSession, rememberMe: boolean): void {
  const serialized = JSON.stringify(session);
  localStorage.removeItem(SESSION_STORAGE_KEY);
  sessionStorage.removeItem(SESSION_STORAGE_KEY);
  if (rememberMe) {
    localStorage.setItem(SESSION_STORAGE_KEY, serialized);
  } else {
    sessionStorage.setItem(SESSION_STORAGE_KEY, serialized);
  }
}

export const authService = {
  async login(credentials: LoginCredentials): Promise<AuthSession> {
    await delay(220);
    const identifier = credentials.identifier.trim().toLowerCase();
    if (!identifier || !credentials.password) {
      throw new Error('Veuillez saisir votre identifiant et votre mot de passe.');
    }

    const db = getDb();
    const matchedUser = db.users.find(
      (u) => u.email.toLowerCase() === identifier && u.status === 'ACTIVE'
    );

    if (!matchedUser) {
      throw new Error('Identifiant ou mot de passe incorrect.');
    }

    const session: AuthSession = {
      user: matchedUser,
      token: `mock-jwt-${matchedUser.id}-${Date.now()}`,
      expiresAt: Date.now() + (credentials.rememberMe ? 7 : 1) * 24 * 60 * 60 * 1000,
    };

    writeStoredSession(session, Boolean(credentials.rememberMe));
    return session;
  },

  async register(payload: RegisterPayload): Promise<AuthSession> {
    await delay(250);
    const firstName = payload.firstName.trim();
    const lastName = payload.lastName.trim();
    const email = payload.email.trim().toLowerCase();
    const role = payload.role;

    if (!firstName || !lastName) {
      throw new Error('Veuillez renseigner votre prénom et votre nom.');
    }
    if (!email || !email.includes('@')) {
      throw new Error('Veuillez saisir une adresse e-mail valide.');
    }
    if (payload.password.length < 8) {
      throw new Error('Le mot de passe doit contenir au moins 8 caractères.');
    }
    if (payload.password !== payload.confirmPassword) {
      throw new Error('Les mots de passe ne correspondent pas.');
    }

    const db = getDb();
    let matchedTeacherCodeSpecialty: string | undefined;

    // Security check for privileged roles
    if (role === 'ADMIN') {
      const expectedCode = DEV_INVITATION_CODES.ADMIN;
      if (!payload.invitationCode || payload.invitationCode.trim() !== expectedCode) {
        throw new Error('Code d’autorisation direction invalide ou manquant.');
      }
    } else if (role === 'TEACHER') {
      const submittedCode = payload.invitationCode?.trim();
      const foundCode = db.teacherInvitationCodes.find(
        (c) => c.code === submittedCode && !c.isUsed
      );
      if (!foundCode) {
        throw new Error('Code d’invitation enseignant invalide ou déjà utilisé.');
      }
      foundCode.isUsed = true;
      foundCode.usedByEmail = email;
      foundCode.usedAt = new Date().toISOString().slice(0, 10);
      matchedTeacherCodeSpecialty = foundCode.specialty;
    }

    const exists = db.users.some((u) => u.email.toLowerCase() === email);
    if (exists) {
      throw new Error('Un compte existe déjà avec cette adresse e-mail.');
    }

    const userId = generateId(`usr-${role.toLowerCase()}`);
    let linkedEntityId: string | undefined;

    if (role === 'STUDENT') {
      const matricule = payload.matricule?.trim().toUpperCase() ?? '';
      if (!matricule) {
        throw new Error('Le matricule élève est obligatoire.');
      }
      if (!isValidMatricule(matricule)) {
        throw new Error('Format de matricule invalide (4 à 32 caractères, sans espaces, lettres/chiffres/tirets).');
      }
      const duplicateMatricule = db.students.some(
        (s) => s.matricule.toUpperCase() === matricule
      );
      if (duplicateMatricule) {
        throw new Error(`Le matricule "${matricule}" est déjà attribué à un autre élève.`);
      }

      const studentId = generateId('stu');
      const newStudent: Student = {
        id: studentId,
        userId,
        matricule,
        firstName,
        lastName,
        email,
        phone: payload.phone?.trim() || undefined,
        dateOfBirth: '2010-01-01',
        gender: 'F',
        address: payload.address?.trim() || '',
        status: 'ACTIVE',
        parentIds: [],
        enrollments: [
          {
            academicYearId: db.settings.currentAcademicYearId,
            classId: 'cls-2a',
            status: 'ENROLLED',
          },
        ],
      };
      db.students.push(newStudent);
      linkedEntityId = studentId;
    } else if (role === 'PARENT') {
      const rawMatricules = (payload.childMatricules ?? [])
        .map((m) => m.trim().toUpperCase())
        .filter(Boolean);

      if (rawMatricules.length === 0) {
        throw new Error('Veuillez saisir au moins un matricule d’enfant.');
      }

      const uniqueMatricules = Array.from(new Set(rawMatricules));
      for (const mat of uniqueMatricules) {
        if (!isValidMatricule(mat)) {
          throw new Error(`Format de matricule invalide : "${mat}" (sans espaces, 4 caractères min.).`);
        }
      }

      const parentId = generateId('par');
      const linkedStudents: string[] = [];
      for (const mat of uniqueMatricules) {
        const matched = db.students.find((s) => s.matricule.toUpperCase() === mat);
        if (!matched) {
          throw new Error(`Aucun élève trouvé avec le matricule "${mat}".`);
        }
        linkedStudents.push(matched.id);
      }

      // Apply links after all matricules are verified
      for (const sid of linkedStudents) {
        const stu = db.students.find((s) => s.id === sid);
        if (stu && !stu.parentIds.includes(parentId)) {
          stu.parentIds.push(parentId);
        }
      }

      const newParent: Parent = {
        id: parentId,
        userId,
        firstName,
        lastName,
        email,
        phone: payload.phone?.trim() || '',
        address: payload.address?.trim() || '',
        profession: payload.profession?.trim() || 'Parent d’élève',
        status: 'ACTIVE',
        studentIds: linkedStudents,
      };
      db.parents.push(newParent);
      linkedEntityId = parentId;
    } else if (role === 'TEACHER') {
      const teacherId = generateId('tch');
      const newTeacher: Teacher = {
        id: teacherId,
        userId,
        matricule: `ENS-2026-${String(db.teachers.length + 10).padStart(3, '0')}`,
        firstName,
        lastName,
        email,
        phone: payload.phone?.trim() || '',
        specialty: payload.specialty?.trim() || matchedTeacherCodeSpecialty || 'Enseignement Général',
        status: 'ACTIVE',
        hireDate: new Date().toISOString().slice(0, 10),
      };
      db.teachers.push(newTeacher);
      linkedEntityId = teacherId;
    }

    const newUser: User = {
      id: userId,
      firstName,
      lastName,
      email,
      phone: payload.phone?.trim() || undefined,
      role,
      status: 'ACTIVE',
      linkedEntityId,
    };

    db.users.push(newUser);
    db.notifications.unshift({
      id: generateId('notif'),
      recipientRole: role,
      title: 'Bienvenue sur le portail académique',
      message: `Votre compte a été créé avec succès.`,
      type: 'ANNOUNCEMENT',
      isRead: false,
      createdAt: new Date().toISOString(),
      targetRoute: ROLE_DEFAULT_ROUTES[role],
    });

    const session: AuthSession = {
      user: newUser,
      token: `mock-jwt-${newUser.id}-${Date.now()}`,
      expiresAt: Date.now() + 24 * 60 * 60 * 1000,
    };

    writeStoredSession(session, false);
    return session;
  },

  async logout(): Promise<void> {
    await delay(80);
    localStorage.removeItem(SESSION_STORAGE_KEY);
    sessionStorage.removeItem(SESSION_STORAGE_KEY);
  },

  async getCurrentUser(): Promise<User | null> {
    await delay(60);
    const session = readStoredSession();
    return session ? session.user : null;
  },

  async refreshSession(): Promise<AuthSession | null> {
    await delay(80);
    const session = readStoredSession();
    if (!session) return null;
    const refreshed: AuthSession = {
      ...session,
      expiresAt: Date.now() + 24 * 60 * 60 * 1000,
    };
    const isPersistent = Boolean(localStorage.getItem(SESSION_STORAGE_KEY));
    writeStoredSession(refreshed, isPersistent);
    return refreshed;
  },

  async requestPasswordReset(email: string): Promise<void> {
    await delay(250);
    if (!email.trim() || !email.includes('@')) {
      throw new Error('Veuillez saisir une adresse e-mail valide.');
    }
  },

  async updateProfile(userId: string, data: Partial<Pick<User, 'firstName' | 'lastName' | 'email' | 'phone'>>): Promise<User> {
    await delay(150);
    const db = getDb();
    const idx = db.users.findIndex((u) => u.id === userId);
    if (idx === -1) throw new Error('Utilisateur introuvable.');
    db.users[idx] = { ...db.users[idx], ...data };

    const session = readStoredSession();
    if (session && session.user.id === userId) {
      const isPersistent = Boolean(localStorage.getItem(SESSION_STORAGE_KEY));
      writeStoredSession({ ...session, user: db.users[idx] }, isPersistent);
    }
    return db.users[idx];
  },

  async changePassword(_userId: string, currentPassword: string, newPassword: string): Promise<void> {
    await delay(180);
    if (!currentPassword || newPassword.length < 8) {
      throw new Error('Le nouveau mot de passe doit contenir au moins 8 caractères.');
    }
  },
};
