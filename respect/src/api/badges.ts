import { http } from './client';
import { mapBadges } from './mappers';
import type { BadgesDto } from './dto';
import type { CounterName, NotificationCounts } from '../types/models';

export async function fetchBadges(): Promise<NotificationCounts> {
  const { data } = await http.get<{ data: BadgesDto }>('/me/badges');
  return mapBadges(data.data);
}

export async function resetBadge(counter: CounterName): Promise<void> {
  await http.post(`/me/badges/${counter}/reset`);
}
