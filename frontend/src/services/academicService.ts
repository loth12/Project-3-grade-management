import {
  AcademicYear,
  Class,
  ClassSubject,
  SchoolSettings,
  Semester,
  Series,
  Subject,
} from '../types/domain';
import { delay, generateId, getDb } from './apiAdapter';

/* ==========================================================================
   ACADEMIC STRUCTURE SERVICES — Years, Semesters, Classes, Series, Subjects
   ========================================================================== */

export const academicYearService = {
  async getAcademicYears(): Promise<AcademicYear[]> {
    await delay();
    return [...getDb().academicYears];
  },

  async getCurrentAcademicYear(): Promise<AcademicYear> {
    await delay();
    const db = getDb();
    return db.academicYears.find((y) => y.isCurrent) ?? db.academicYears[0];
  },

  async getSemesters(academicYearId?: string): Promise<Semester[]> {
    await delay();
    return getDb().semesters.filter(
      (s) => !academicYearId || s.academicYearId === academicYearId
    );
  },

  async createAcademicYear(data: Omit<AcademicYear, 'id'>): Promise<AcademicYear> {
    await delay(160);
    const db = getDb();
    const year: AcademicYear = { ...data, id: generateId('ay') };
    if (year.isCurrent) {
      db.academicYears.forEach((y) => (y.isCurrent = false));
    }
    db.academicYears.push(year);
    db.semesters.push(
      {
        id: generateId('sem'),
        academicYearId: year.id,
        name: 'Semestre 1',
        order: 1,
        startDate: year.startDate,
        endDate: year.endDate,
        isCurrent: year.isCurrent,
      },
      {
        id: generateId('sem'),
        academicYearId: year.id,
        name: 'Semestre 2',
        order: 2,
        startDate: year.startDate,
        endDate: year.endDate,
        isCurrent: false,
      }
    );
    return year;
  },
};

export const classService = {
  async getSeries(): Promise<Series[]> {
    await delay();
    return [...getDb().series];
  },

  async createSeries(data: Omit<Series, 'id'>): Promise<Series> {
    await delay(140);
    const item: Series = { ...data, id: generateId('ser') };
    getDb().series.push(item);
    return item;
  },

  async getClasses(academicYearId?: string): Promise<Class[]> {
    await delay();
    return getDb().classes.filter(
      (c) => !academicYearId || c.academicYearId === academicYearId
    );
  },

  async getClassById(id: string): Promise<Class | undefined> {
    await delay();
    return getDb().classes.find((c) => c.id === id);
  },

  async createClass(data: Omit<Class, 'id'>): Promise<Class> {
    await delay(160);
    const item: Class = { ...data, id: generateId('cls') };
    getDb().classes.push(item);
    return item;
  },

  async updateClass(id: string, data: Partial<Class>): Promise<Class> {
    await delay(140);
    const db = getDb();
    const idx = db.classes.findIndex((c) => c.id === id);
    if (idx === -1) throw new Error('Classe introuvable.');
    db.classes[idx] = { ...db.classes[idx], ...data };
    return db.classes[idx];
  },

  async getClassSubjects(classId?: string, academicYearId?: string): Promise<ClassSubject[]> {
    await delay();
    return getDb().classSubjects.filter(
      (cs) =>
        (!classId || cs.classId === classId) &&
        (!academicYearId || cs.academicYearId === academicYearId)
    );
  },

  async assignSubjectToClass(data: Omit<ClassSubject, 'id'>): Promise<ClassSubject> {
    await delay(140);
    const db = getDb();
    const existing = db.classSubjects.find(
      (cs) =>
        cs.classId === data.classId &&
        cs.subjectId === data.subjectId &&
        cs.academicYearId === data.academicYearId
    );
    if (existing) {
      existing.coefficient = data.coefficient;
      return existing;
    }
    const created: ClassSubject = { ...data, id: generateId('cs') };
    db.classSubjects.push(created);
    return created;
  },
};

export const subjectService = {
  async getSubjects(): Promise<Subject[]> {
    await delay();
    return [...getDb().subjects];
  },

  async createSubject(data: Omit<Subject, 'id'>): Promise<Subject> {
    await delay(150);
    const item: Subject = { ...data, id: generateId('sub') };
    getDb().subjects.push(item);
    return item;
  },

  async updateSubject(id: string, data: Partial<Subject>): Promise<Subject> {
    await delay(140);
    const db = getDb();
    const idx = db.subjects.findIndex((s) => s.id === id);
    if (idx === -1) throw new Error('Matière introuvable.');
    db.subjects[idx] = { ...db.subjects[idx], ...data };
    return db.subjects[idx];
  },
};

export const settingsService = {
  async getSettings(): Promise<SchoolSettings> {
    await delay();
    return { ...getDb().settings };
  },

  async updateSettings(data: Partial<SchoolSettings>): Promise<SchoolSettings> {
    await delay(160);
    const db = getDb();
    db.settings = { ...db.settings, ...data };
    return { ...db.settings };
  },
};
