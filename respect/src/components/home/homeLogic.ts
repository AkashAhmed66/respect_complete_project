import type {
  Happiness,
  Notice,
  NotificationCounts,
  Survey,
  Ticket,
  Tip,
  Training,
} from '../../types/models';
import { isPast } from '../../utils/date';

/** The newest few of each kind, as Home loads them. */
export interface HomeLists {
  notices: Notice[];
  tips: Tip[];
  trainings: Training[];
  surveys: Survey[];
  happiness: Happiness[];
  tickets: Ticket[];
}

export const EMPTY_LISTS: HomeLists = {
  notices: [],
  tips: [],
  trainings: [],
  surveys: [],
  happiness: [],
  tickets: [],
};

/** A quiz or survey the worker has not answered yet and that is still open. */
export type TodoItem =
  | { kind: 'quiz'; item: Survey }
  | { kind: 'survey'; item: Happiness };

/** A tip or training shown in "For you". */
export type ForYouItem =
  | { kind: 'tip'; item: Tip }
  | { kind: 'training'; item: Training };

export interface HomeView {
  latestNotice: Notice | null;
  /** Unanswered, not ended, the one ending soonest first (no end date last). */
  todo: TodoItem[];
  openTickets: Ticket[];
  /** The most recent grievance, open or closed. */
  latestTicket: Ticket | null;
  forYou: ForYouItem[];
}

const MAX_TODO = 3;
const MAX_FOR_YOU = 4;

const isOpen = (endsAt: string | null, now: number) => !isPast(endsAt, now);

const endTime = (endsAt: string | null): number => {
  if (!endsAt) {
    return Number.POSITIVE_INFINITY;
  }
  const time = new Date(
    endsAt.includes('T') ? endsAt : endsAt.replace(' ', 'T'),
  ).getTime();
  return Number.isNaN(time) ? Number.POSITIVE_INFINITY : time;
};

/** Everything Home shows, worked out from the lists (newest first, as the API sends them). */
export function deriveHome(
  lists: HomeLists,
  now: number = Date.now(),
): HomeView {
  const todo: TodoItem[] = [
    ...lists.surveys
      .filter(s => !s.answered && isOpen(s.endsAt, now))
      .map(item => ({ kind: 'quiz' as const, item })),
    ...lists.happiness
      .filter(h => !h.answered && isOpen(h.endsAt, now))
      .map(item => ({ kind: 'survey' as const, item })),
  ]
    .sort((a, b) => endTime(a.item.endsAt) - endTime(b.item.endsAt))
    .slice(0, MAX_TODO);

  // One tip and one training first, then the next of each, so both kinds show.
  const forYou: ForYouItem[] = [];
  for (let i = 0; forYou.length < MAX_FOR_YOU; i++) {
    const tip = lists.tips[i];
    const training = lists.trainings[i];
    if (!tip && !training) {
      break;
    }
    if (tip) {
      forYou.push({ kind: 'tip', item: tip });
    }
    if (training && forYou.length < MAX_FOR_YOU) {
      forYou.push({ kind: 'training', item: training });
    }
  }

  return {
    latestNotice: lists.notices[0] ?? null,
    todo,
    openTickets: lists.tickets.filter(t => t.status !== 'closed'),
    latestTicket: lists.tickets[0] ?? null,
    forYou,
  };
}

export interface SummaryStat {
  key: 'notice' | 'tips' | 'ticket' | 'todo';
  count: number;
}

/** The four numbers of "At a glance", from the unread badges. */
export function summaryStats(counts: NotificationCounts): SummaryStat[] {
  return [
    { key: 'notice', count: counts.notice },
    { key: 'tips', count: counts.tips },
    { key: 'ticket', count: counts.ticket },
    { key: 'todo', count: counts.quiz + counts.survey + counts.training },
  ];
}

export const isAllCaughtUp = (counts: NotificationCounts): boolean =>
  summaryStats(counts).every(stat => stat.count <= 0);
