import { initialDatabase, MockDatabase } from '../mock/database';

/* ==========================================================================
   API ADAPTER — Swappable Transport Layer
   Currently backed by in-memory MockDatabase; replace with HTTP client later.
   ========================================================================== */

const db: MockDatabase = structuredClone(initialDatabase);

export const delay = (ms = 120): Promise<void> =>
  new Promise((resolve) => setTimeout(resolve, ms));

export function getDb(): MockDatabase {
  return db;
}

export function generateId(prefix: string): string {
  return `${prefix}-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 6)}`;
}
