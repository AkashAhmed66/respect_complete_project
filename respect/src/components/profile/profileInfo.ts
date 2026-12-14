import type { User } from '../../types/models';

/** "Factory · Department" for the header, skipping whatever is missing. */
export function profileSubtitle(
  user: Pick<User, 'factoryName' | 'department'>,
): string {
  return [user.factoryName, user.department]
    .map(part => part?.trim())
    .filter(Boolean)
    .join(' · ');
}
