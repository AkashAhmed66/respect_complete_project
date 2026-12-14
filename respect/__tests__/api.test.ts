const mockGet = jest.fn();
const mockPost = jest.fn();
const mockPut = jest.fn();

jest.mock('../src/api/client', () => ({
  http: {
    get: (...a: unknown[]) => mockGet(...a),
    post: (...a: unknown[]) => mockPost(...a),
    put: (...a: unknown[]) => mockPut(...a),
  },
}));

import { login, logout, refresh } from '../src/api/auth';
import {
  changePassword,
  changeProfilePicture,
  fetchMe,
  updateDeviceToken,
} from '../src/api/me';
import { fetchBadges, resetBadge } from '../src/api/badges';
import { markSeen } from '../src/api/seen';
import {
  fetchHappiness,
  fetchNotices,
  fetchSurveys,
  fetchTips,
  fetchTrainings,
} from '../src/api/content';
import {
  fetchHappinessSurvey,
  fetchSurvey,
  submitAttempt,
  submitHappinessResponse,
} from '../src/api/surveys';
import {
  createTicket,
  fetchMessages,
  fetchTicket,
  fetchTickets,
  sendMessage,
} from '../src/api/tickets';
import type { MessageDto, TicketDto, UserDto } from '../src/api/dto';

const userDto: UserDto = {
  id: 1,
  name: 'W',
  email: null,
  phone: '017',
  country_code: null,
  image_url: null,
  role_id: 3,
  factory_id: 33,
  factory_name: 'F',
  department: 'HR',
  section: null,
  company_id: null,
  designation: null,
  gender: null,
};

const ticketDto: TicketDto = {
  id: 9,
  number: 'RES-000009',
  topic: 'Food',
  title: 'T',
  details: 'D',
  status: 'open',
  anonymous: false,
  image_url: null,
  created_at: '2026-01-01T00:00:00+00:00',
  last_message_at: null,
};

const messageDto = (id: number): MessageDto => ({
  id,
  ticket_id: 9,
  sender: 'user',
  body: `m${id}`,
  is_deleted: false,
  edited_at: null,
  reply_to_id: null,
  created_at: '2026-01-01T00:00:00+00:00',
});

beforeEach(() => {
  mockGet.mockReset();
  mockPost.mockReset();
  mockPut.mockReset();
});

describe('auth', () => {
  const response = {
    data: {
      token: '1|abc',
      token_type: 'Bearer',
      expires_at: '2027-02-12T10:00:00+00:00',
      user: userDto,
    },
  };

  it('logs in with identifier + device and maps the session', async () => {
    mockPost.mockResolvedValue(response);
    const session = await login({
      identifier: ' a@b.com ',
      password: 'pw',
      fcmToken: 't',
    });
    expect(mockPost).toHaveBeenCalledWith('/auth/login', {
      identifier: 'a@b.com',
      password: 'pw',
      device: {
        fcm_token: 't',
        platform: expect.stringMatching(/^(ios|android)$/),
      },
    });
    expect(session).toMatchObject({
      token: '1|abc',
      expiresAt: '2027-02-12T10:00:00+00:00',
    });
    expect(session.user.factoryId).toBe(33);
  });

  it('sends a null fcm_token when push is unavailable', async () => {
    mockPost.mockResolvedValue(response);
    await login({ identifier: '017', password: 'pw', fcmToken: null });
    expect(mockPost.mock.calls[0][1].device.fcm_token).toBeNull();
  });

  it('refreshes the token', async () => {
    mockPost.mockResolvedValue(response);
    const session = await refresh();
    expect(mockPost.mock.calls[0][0]).toBe('/auth/refresh');
    expect(session.token).toBe('1|abc');
  });

  it('logs out, optionally with an explicit token', async () => {
    mockPost.mockResolvedValue({ data: null });
    await logout('tok');
    expect(mockPost).toHaveBeenCalledWith('/auth/logout', undefined, {
      headers: { Authorization: 'Bearer tok' },
    });
    await logout();
    expect(mockPost).toHaveBeenLastCalledWith(
      '/auth/logout',
      undefined,
      undefined,
    );
  });
});

describe('me', () => {
  it('reads the profile (bare or wrapped)', async () => {
    mockGet
      .mockResolvedValueOnce({ data: userDto })
      .mockResolvedValueOnce({ data: { data: userDto } });
    expect((await fetchMe()).factoryName).toBe('F');
    expect((await fetchMe()).department).toBe('HR');
    expect(mockGet).toHaveBeenCalledWith('/me');
  });

  it('changes the password with PUT and snake_case fields', async () => {
    mockPut.mockResolvedValue({ data: null });
    await changePassword({
      currentPassword: 'a',
      password: 'bbbbbbbb',
      passwordConfirmation: 'bbbbbbbb',
    });
    expect(mockPut).toHaveBeenCalledWith('/me/password', {
      current_password: 'a',
      password: 'bbbbbbbb',
      password_confirmation: 'bbbbbbbb',
    });
  });

  it('uploads the photo as multipart `image` and unwraps `{data: User}`', async () => {
    mockPost.mockResolvedValue({
      data: { data: { ...userDto, image_url: 'https://x/y.jpg' } },
    });
    const user = await changeProfilePicture({
      uri: 'file:///a.jpg',
      name: 'a.jpg',
      type: 'image/jpeg',
    });
    const [path, body, config] = mockPost.mock.calls[0];
    expect(path).toBe('/me/photo');
    expect(body).toBeInstanceOf(FormData);
    expect(config.headers['Content-Type']).toBe('multipart/form-data');
    expect(user.imageUrl).toBe('https://x/y.jpg');
  });

  it('registers a refreshed push token', async () => {
    mockPut.mockResolvedValue({ data: null });
    await updateDeviceToken('new');
    expect(mockPut).toHaveBeenCalledWith('/me/device', { fcm_token: 'new' });
  });
});

describe('badges and seen', () => {
  it('reads badges with the API counter names', async () => {
    mockGet.mockResolvedValue({
      data: {
        data: {
          notice: 2,
          tips: 1,
          quiz: 0,
          survey: 0,
          ticket: 3,
          training: 0,
          more: 4,
        },
      },
    });
    expect(await fetchBadges()).toEqual({
      notice: 2,
      tips: 1,
      quiz: 0,
      survey: 0,
      ticket: 3,
      training: 0,
      more: 4,
    });
    expect(mockGet).toHaveBeenCalledWith('/me/badges');
  });

  it('resets one badge', async () => {
    mockPost.mockResolvedValue({ data: null });
    await resetBadge('quiz');
    expect(mockPost).toHaveBeenCalledWith('/me/badges/quiz/reset');
  });

  it('marks content as opened', async () => {
    mockPost.mockResolvedValue({ data: null });
    await markSeen('trainings', 5);
    expect(mockPost).toHaveBeenCalledWith('/trainings/5/seen');
  });
});

describe('content lists', () => {
  const page = (ids: number[], next: string | null) => ({
    data: {
      data: ids.map(id => ({
        id,
        title: 't',
        description: 'd',
        published_at: '2026-01-01T00:00:00+00:00',
        image_url: null,
        author: null,
        departments: [],
        factory_id: 0,
        seen: id === 1,
      })),
      meta: { per_page: 20, has_more: next !== null, next_cursor: next },
    },
  });

  it('requests the first page without a cursor and maps items', async () => {
    mockGet.mockResolvedValue(page([1, 2], 'c2'));
    const result = await fetchNotices();
    expect(mockGet).toHaveBeenCalledWith('/notices', undefined);
    expect(result.nextCursor).toBe('c2');
    expect(result.items.map(i => [i.id, i.seen])).toEqual([
      [1, true],
      [2, false],
    ]);
  });

  it('passes the cursor on and reports the last page with a null cursor', async () => {
    mockGet.mockResolvedValue(page([3], null));
    expect((await fetchTips('c2')).nextCursor).toBeNull();
    expect(mockGet).toHaveBeenCalledWith('/tips', { params: { cursor: 'c2' } });
  });

  it.each([
    [fetchTrainings, '/trainings'],
    [fetchSurveys, '/surveys'],
    [fetchHappiness, '/happiness-surveys'],
  ])('uses the v1 path %#', async (fetcher, path) => {
    mockGet.mockResolvedValue({
      data: {
        data: [],
        meta: { per_page: 20, has_more: false, next_cursor: null },
      },
    });
    await fetcher();
    expect(mockGet).toHaveBeenCalledWith(path, undefined);
  });
});

describe('surveys', () => {
  const answers = [{ questionId: 11, option: 2 }];

  it('loads quiz and satisfaction details', async () => {
    const base = {
      id: 1,
      title: 't',
      published_at: 'p',
      ends_at: null,
      image_url: null,
      question_count: 1,
      answered: false,
    };
    const questions = [
      { id: 11, text: 'q', options: [{ value: 1, label: 'a' }] },
    ];
    mockGet
      .mockResolvedValueOnce({ data: { ...base, author: null, questions } })
      .mockResolvedValueOnce({ data: { ...base, questions } });
    expect((await fetchSurvey(1)).questions[0].options[0]).toEqual({
      value: 1,
      label: 'a',
    });
    expect(mockGet).toHaveBeenLastCalledWith('/surveys/1');
    expect((await fetchHappinessSurvey(1)).questions).toHaveLength(1);
    expect(mockGet).toHaveBeenLastCalledWith('/happiness-surveys/1');
  });

  it('submits an attempt with the idempotency key and maps the result', async () => {
    mockPost.mockResolvedValue({
      data: {
        score_percent: 80,
        passed: false,
        recorded: false,
        results: [{ question_id: 11, correct: true }],
      },
    });
    const result = await submitAttempt(1, answers, 'key-12345678');
    expect(mockPost).toHaveBeenCalledWith(
      '/surveys/1/attempts',
      { answers: [{ question_id: 11, option: 2 }] },
      { headers: { 'Idempotency-Key': 'key-12345678' } },
    );
    expect(result).toEqual({
      scorePercent: 80,
      passed: false,
      recorded: false,
      results: [{ questionId: 11, correct: true }],
    });
  });

  it('submits happiness responses with the idempotency key', async () => {
    mockPost.mockResolvedValue({ data: null });
    await submitHappinessResponse(4, answers, 'key-12345678');
    expect(mockPost).toHaveBeenCalledWith(
      '/happiness-surveys/4/responses',
      { answers: [{ question_id: 11, option: 2 }] },
      { headers: { 'Idempotency-Key': 'key-12345678' } },
    );
  });

  it('sends no header without a key', async () => {
    mockPost.mockResolvedValue({ data: null });
    await submitHappinessResponse(4, answers);
    expect(mockPost.mock.calls[0][2]).toEqual({});
  });
});

describe('tickets', () => {
  const base = { topic: 'Food', title: 'T', details: 'D', anonymous: true };

  it('lists tickets with a cursor', async () => {
    mockGet.mockResolvedValue({
      data: {
        data: [ticketDto],
        meta: { per_page: 20, has_more: true, next_cursor: 'n' },
      },
    });
    const page = await fetchTickets('c');
    expect(mockGet).toHaveBeenCalledWith('/tickets', {
      params: { cursor: 'c' },
    });
    expect(page.nextCursor).toBe('n');
    expect(page.items[0].number).toBe('RES-000009');
  });

  it('reads one ticket', async () => {
    mockGet.mockResolvedValue({ data: ticketDto });
    expect((await fetchTicket(9)).id).toBe(9);
    expect(mockGet).toHaveBeenCalledWith('/tickets/9');
  });

  it('posts JSON with a boolean `anonymous` and the idempotency key', async () => {
    mockPost.mockResolvedValue({ data: ticketDto });
    await createTicket(base, 'key-12345678');
    expect(mockPost).toHaveBeenCalledWith(
      '/tickets',
      { topic: 'Food', title: 'T', details: 'D', anonymous: true },
      { headers: { 'Idempotency-Key': 'key-12345678' } },
    );
    expect(JSON.stringify(mockPost.mock.calls[0][1])).not.toMatch(
      /user_id|factory_id|anonymus/,
    );
  });

  it('posts multipart form data with an image and keeps the idempotency key', async () => {
    mockPost.mockResolvedValue({ data: ticketDto });
    await createTicket(
      {
        ...base,
        anonymous: false,
        image: { uri: 'file:///a.jpg', name: 'a.jpg', type: 'image/jpeg' },
      },
      'key-12345678',
    );
    const [path, body, config] = mockPost.mock.calls[0];
    expect(path).toBe('/tickets');
    expect(body).toBeInstanceOf(FormData);
    expect(config.headers['Content-Type']).toBe('multipart/form-data');
    expect(config.headers['Idempotency-Key']).toBe('key-12345678');
  });

  it('loads every page of a chat, oldest first', async () => {
    mockGet
      .mockResolvedValueOnce({
        data: {
          data: [messageDto(1), messageDto(2)],
          meta: { per_page: 2, has_more: true, next_cursor: 'x' },
        },
      })
      .mockResolvedValueOnce({
        data: {
          data: [messageDto(3)],
          meta: { per_page: 2, has_more: false, next_cursor: null },
        },
      });
    const messages = await fetchMessages(9);
    expect(messages.map(m => m.id)).toEqual([1, 2, 3]);
    expect(mockGet).toHaveBeenNthCalledWith(1, '/tickets/9/messages', {
      params: {},
    });
    expect(mockGet).toHaveBeenNthCalledWith(2, '/tickets/9/messages', {
      params: { cursor: 'x' },
    });
  });

  it('polls with after_id', async () => {
    mockGet.mockResolvedValue({ data: { data: [messageDto(8)] } });
    const messages = await fetchMessages(9, 7);
    expect(mockGet).toHaveBeenCalledWith('/tickets/9/messages', {
      params: { after_id: 7 },
    });
    expect(messages).toHaveLength(1);
  });

  it('sends a message with the idempotency key', async () => {
    mockPost.mockResolvedValue({ data: messageDto(10) });
    const message = await sendMessage(9, 'hello', 'key-12345678');
    expect(mockPost).toHaveBeenCalledWith(
      '/tickets/9/messages',
      { body: 'hello' },
      { headers: { 'Idempotency-Key': 'key-12345678' } },
    );
    expect(message.id).toBe(10);
  });
});
