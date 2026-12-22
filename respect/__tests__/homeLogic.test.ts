import {
  EMPTY_LISTS,
  deriveHome,
  isAllCaughtUp,
  summaryStats,
} from '../src/components/home/homeLogic';
import type {
  Happiness,
  NotificationCounts,
  Survey,
  Ticket,
  Tip,
  Training,
} from '../src/types/models';

const NOW = new Date('2026-12-22T12:00:00Z').getTime();

const survey = (id: number, extra: Partial<Survey> = {}): Survey => ({
  id,
  title: `Quiz ${id}`,
  publishedAt: '2026-12-01T00:00:00+00:00',
  endsAt: null,
  imageUrl: null,
  author: null,
  questionCount: 3,
  answered: false,
  seen: false,
  ...extra,
});
const happiness = (id: number, extra: Partial<Happiness> = {}): Happiness => ({
  id,
  title: `Survey ${id}`,
  publishedAt: '2026-12-01T00:00:00+00:00',
  endsAt: null,
  imageUrl: null,
  questionCount: 3,
  answered: false,
  seen: false,
  ...extra,
});
const ticket = (id: number, status: string): Ticket =>
  ({ id, status, title: `T${id}` } as Ticket);
const tip = (id: number): Tip => ({ id, title: `Tip ${id}` } as Tip);
const training = (id: number): Training =>
  ({ id, title: `Training ${id}` } as Training);

const counts = (
  over: Partial<NotificationCounts> = {},
): NotificationCounts => ({
  notice: 0,
  tips: 0,
  quiz: 0,
  survey: 0,
  ticket: 0,
  training: 0,
  more: 0,
  ...over,
});

describe('Home: what is shown', () => {
  it('has nothing to show for empty lists', () => {
    expect(deriveHome(EMPTY_LISTS, NOW)).toEqual({
      latestNotice: null,
      todo: [],
      openTickets: [],
      latestTicket: null,
      forYou: [],
    });
  });

  it('takes the newest notice and the newest grievance', () => {
    const view = deriveHome(
      {
        ...EMPTY_LISTS,
        notices: [
          { id: 9, title: 'Newest' } as never,
          { id: 8, title: 'Older' } as never,
        ],
        tickets: [ticket(5, 'closed'), ticket(4, 'open'), ticket(3, 'open')],
      },
      NOW,
    );

    expect(view.latestNotice?.id).toBe(9);
    expect(view.latestTicket?.id).toBe(5);
    expect(view.openTickets.map(t => t.id)).toEqual([4, 3]);
  });

  it('lists what is waiting: unanswered and still open, the one ending soonest first', () => {
    const view = deriveHome(
      {
        ...EMPTY_LISTS,
        surveys: [
          survey(1, { endsAt: '2026-12-30T00:00:00+00:00' }),
          survey(2, { answered: true }),
          survey(3, { endsAt: '2026-12-01T00:00:00+00:00' }), // ended
        ],
        happiness: [
          happiness(4, { endsAt: '2026-12-25T00:00:00+00:00' }),
          happiness(5), // no end date: last
        ],
      },
      NOW,
    );

    expect(view.todo.map(entry => `${entry.kind}:${entry.item.id}`)).toEqual([
      'survey:4',
      'quiz:1',
      'survey:5',
    ]);
  });

  it('shows at most three waiting items', () => {
    const view = deriveHome(
      { ...EMPTY_LISTS, surveys: [1, 2, 3, 4, 5].map(id => survey(id)) },
      NOW,
    );
    expect(view.todo).toHaveLength(3);
  });

  it('mixes tips and trainings so both kinds show, four at most', () => {
    const view = deriveHome(
      {
        ...EMPTY_LISTS,
        tips: [tip(1), tip(2), tip(3)],
        trainings: [training(10), training(11)],
      },
      NOW,
    );

    expect(view.forYou.map(entry => `${entry.kind}:${entry.item.id}`)).toEqual([
      'tip:1',
      'training:10',
      'tip:2',
      'training:11',
    ]);
    expect(
      deriveHome({ ...EMPTY_LISTS, tips: [tip(1)] }, NOW).forYou,
    ).toHaveLength(1);
  });
});

describe('Home: at a glance', () => {
  it('adds quizzes, surveys and trainings into "to do"', () => {
    expect(
      summaryStats(
        counts({ notice: 2, ticket: 1, quiz: 1, survey: 2, training: 1 }),
      ),
    ).toEqual([
      { key: 'notice', count: 2 },
      { key: 'tips', count: 0 },
      { key: 'ticket', count: 1 },
      { key: 'todo', count: 4 },
    ]);
  });

  it('knows when everything has been seen', () => {
    expect(isAllCaughtUp(counts())).toBe(true);
    expect(isAllCaughtUp(counts({ more: 5 }))).toBe(true); // the More tab is not one of the four
    expect(isAllCaughtUp(counts({ tips: 1 }))).toBe(false);
  });
});
