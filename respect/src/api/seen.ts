import { http } from './client';
import type { ID, SeenType } from '../types/models';

/** Mark a notice / tip / training as opened (idempotent on the server). */
export async function markSeen(type: SeenType, id: ID): Promise<void> {
  await http.post(`/${type}/${id}/seen`);
}
