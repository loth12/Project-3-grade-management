import { Parent, Student, Teacher, TeacherAssignment, TeacherInvitationCode } from '../types/domain';
import { delay, generateId, getDb } from './apiAdapter';
import { isValidMatricule } from './authService';

/* ==========================================================================
   PEOPLE SERVICES — Students, Teachers, Parents
   ========================================================================== */

export const studentService = {
  async getStudents(filters?: { academicYearId?: string; classId?: string; search?: string; status?: string }): Promise<Student[]> {
    await delay();
    let list = [...getDb().students];
    if (filters?.academicYearId) {
      list = list.filter((s) =>
        s.enrollments.some((e) => e.academicYearId === filters.academicYearId)
      );
    }
    if (filters?.classId) {
      list = list.filter((s) =>
        s.enrollments.some(
          (e) =>
            e.classId === filters.classId &&
            (!filters.academicYearId || e.academicYearId === filters.academicYearId)
        )
      );
    }
    if (filters?.status) {
      list = list.filter((s) => s.status === filters.status);
    }
    if (filters?.search) {
      const q = filters.search.toLowerCase();
      list = list.filter(
        (s) =>
          s.firstName.toLowerCase().includes(q) ||
          s.lastName.toLowerCase().includes(q) ||
          s.matricule.toLowerCase().includes(q) ||
          s.email.toLowerCase().includes(q)
      );
    }
    return list;
  },

  async getStudentById(id: string): Promise<Student | undefined> {
    await delay();
    return getDb().students.find((s) => s.id === id);
  },

  async createStudent(data: Omit<Student, 'id' | 'userId'>): Promise<Student> {
    await delay(180);
    const db = getDb();
    const matricule = data.matricule.trim().toUpperCase();
    if (!isValidMatricule(matricule)) {
      throw new Error('Format de matricule invalide (4 à 32 caractères, sans espaces).');
    }
    if (db.students.some((s) => s.matricule.toUpperCase() === matricule)) {
      throw new Error(`Le matricule "${matricule}" est déjà utilisé.`);
    }
    const userId = generateId('usr-stu');
    const student: Student = {
      ...data,
      matricule,
      id: generateId('stu'),
      userId,
    };
    db.students.unshift(student);
    db.users.push({
      id: userId,
      firstName: student.firstName,
      lastName: student.lastName,
      email: student.email,
      phone: student.phone,
      role: 'STUDENT',
      status: student.status,
      linkedEntityId: student.id,
    });
    // Sync parent links
    for (const pid of student.parentIds) {
      const parent = db.parents.find((p) => p.id === pid);
      if (parent && !parent.studentIds.includes(student.id)) {
        parent.studentIds.push(student.id);
      }
    }
    return student;
  },

  async updateStudent(id: string, data: Partial<Student>): Promise<Student> {
    await delay(160);
    const db = getDb();
    const idx = db.students.findIndex((s) => s.id === id);
    if (idx === -1) throw new Error('Élève introuvable.');
    if (data.matricule !== undefined) {
      const matricule = data.matricule.trim().toUpperCase();
      if (!isValidMatricule(matricule)) {
        throw new Error('Format de matricule invalide (4 à 32 caractères, sans espaces).');
      }
      if (db.students.some((s) => s.id !== id && s.matricule.toUpperCase() === matricule)) {
        throw new Error(`Le matricule "${matricule}" est déjà utilisé.`);
      }
      data.matricule = matricule;
    }
    db.students[idx] = { ...db.students[idx], ...data };
    return db.students[idx];
  },

  async deleteStudent(id: string): Promise<void> {
    await delay(160);
    const db = getDb();
    db.students = db.students.filter((s) => s.id !== id);
    db.parents.forEach((p) => {
      p.studentIds = p.studentIds.filter((sid) => sid !== id);
    });
  },
};

export const teacherService = {
  async getTeachers(filters?: { search?: string; status?: string }): Promise<Teacher[]> {
    await delay();
    let list = [...getDb().teachers];
    if (filters?.status) {
      list = list.filter((t) => t.status === filters.status);
    }
    if (filters?.search) {
      const q = filters.search.toLowerCase();
      list = list.filter(
        (t) =>
          t.firstName.toLowerCase().includes(q) ||
          t.lastName.toLowerCase().includes(q) ||
          t.specialty.toLowerCase().includes(q) ||
          t.matricule.toLowerCase().includes(q)
      );
    }
    return list;
  },

  async getTeacherById(id: string): Promise<Teacher | undefined> {
    await delay();
    return getDb().teachers.find((t) => t.id === id);
  },

  async getTeacherAssignments(teacherId?: string, academicYearId?: string): Promise<TeacherAssignment[]> {
    await delay();
    return getDb().teacherAssignments.filter(
      (a) =>
        (!teacherId || a.teacherId === teacherId) &&
        (!academicYearId || a.academicYearId === academicYearId)
    );
  },

  async createTeacher(data: Omit<Teacher, 'id' | 'userId'>): Promise<Teacher> {
    await delay(180);
    const db = getDb();
    const userId = generateId('usr-tch');
    const teacher: Teacher = { ...data, id: generateId('tch'), userId };
    db.teachers.unshift(teacher);
    db.users.push({
      id: userId,
      firstName: teacher.firstName,
      lastName: teacher.lastName,
      email: teacher.email,
      phone: teacher.phone,
      role: 'TEACHER',
      status: teacher.status,
      linkedEntityId: teacher.id,
    });
    return teacher;
  },

  async updateTeacher(id: string, data: Partial<Teacher>): Promise<Teacher> {
    await delay(160);
    const db = getDb();
    const idx = db.teachers.findIndex((t) => t.id === id);
    if (idx === -1) throw new Error('Enseignant introuvable.');
    db.teachers[idx] = { ...db.teachers[idx], ...data };
    return db.teachers[idx];
  },

  async assignTeacher(data: Omit<TeacherAssignment, 'id'>): Promise<TeacherAssignment> {
    await delay(140);
    const db = getDb();
    const exists = db.teacherAssignments.find(
      (a) =>
        a.teacherId === data.teacherId &&
        a.classId === data.classId &&
        a.subjectId === data.subjectId &&
        a.academicYearId === data.academicYearId
    );
    if (exists) return exists;
    const item: TeacherAssignment = { ...data, id: generateId('ta') };
    db.teacherAssignments.push(item);
    return item;
  },

  async removeAssignment(id: string): Promise<void> {
    await delay(120);
    const db = getDb();
    db.teacherAssignments = db.teacherAssignments.filter((a) => a.id !== id);
  },
};

export const teacherCodeService = {
  async getCodes(): Promise<TeacherInvitationCode[]> {
    await delay();
    return [...getDb().teacherInvitationCodes];
  },

  async generateCode(data: { label?: string; specialty?: string }): Promise<TeacherInvitationCode> {
    await delay(150);
    const randomPart = Math.floor(1000 + Math.random() * 9000);
    const item: TeacherInvitationCode = {
      id: generateId('tic'),
      code: `ENS-2026-${randomPart}`,
      label: data.label?.trim() || undefined,
      specialty: data.specialty?.trim() || undefined,
      createdAt: new Date().toISOString().slice(0, 10),
      isUsed: false,
    };
    getDb().teacherInvitationCodes.unshift(item);
    return item;
  },

  async revokeCode(id: string): Promise<void> {
    await delay(120);
    const db = getDb();
    db.teacherInvitationCodes = db.teacherInvitationCodes.filter((c) => c.id !== id || c.isUsed);
  },
};

export const parentService = {
  async getParents(search?: string): Promise<Parent[]> {
    await delay();
    let list = [...getDb().parents];
    if (search) {
      const q = search.toLowerCase();
      list = list.filter(
        (p) =>
          p.firstName.toLowerCase().includes(q) ||
          p.lastName.toLowerCase().includes(q) ||
          p.email.toLowerCase().includes(q)
      );
    }
    return list;
  },

  async getParentById(id: string): Promise<Parent | undefined> {
    await delay();
    return getDb().parents.find((p) => p.id === id);
  },

  async createParent(data: Omit<Parent, 'id' | 'userId'>): Promise<Parent> {
    await delay(180);
    const db = getDb();
    const userId = generateId('usr-par');
    const parent: Parent = { ...data, id: generateId('par'), userId };
    db.parents.unshift(parent);
    db.users.push({
      id: userId,
      firstName: parent.firstName,
      lastName: parent.lastName,
      email: parent.email,
      phone: parent.phone,
      role: 'PARENT',
      status: parent.status,
      linkedEntityId: parent.id,
    });
    // Sync student links
    for (const sid of parent.studentIds) {
      const student = db.students.find((s) => s.id === sid);
      if (student && !student.parentIds.includes(parent.id)) {
        student.parentIds.push(parent.id);
      }
    }
    return parent;
  },

  async updateParent(id: string, data: Partial<Parent>): Promise<Parent> {
    await delay(160);
    const db = getDb();
    const idx = db.parents.findIndex((p) => p.id === id);
    if (idx === -1) throw new Error('Parent introuvable.');
    db.parents[idx] = { ...db.parents[idx], ...data };

    if (data.studentIds) {
      db.students.forEach((s) => {
        const shouldLink = data.studentIds!.includes(s.id);
        if (shouldLink && !s.parentIds.includes(id)) {
          s.parentIds.push(id);
        } else if (!shouldLink && s.parentIds.includes(id)) {
          s.parentIds = s.parentIds.filter((pid) => pid !== id);
        }
      });
    }
    return db.parents[idx];
  },
};
