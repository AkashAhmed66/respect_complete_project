import {
  mapAttemptResult,
  mapAuthSession,
  mapBadges,
  mapHappiness,
  mapHappinessDetail,
  mapLegacyPushItem,
  mapMessage,
  mapNotice,
  mapPage,
  mapSurvey,
  mapSurveyDetail,
  mapTicket,
  mapTip,
  mapTraining,
  mapUser,
  splitLegacyDepartments,
  toAnswerDtos,
  unwrapResource,
} from '../src/api/mappers';
import type { NoticeDto, UserDto } from '../src/api/dto';

jest.mock('../src/config/env', () => ({
  API_BASE_URL: 'http://host/api/v1',
  LEGACY_IMAGE_BASE_URL: 'http://host/images',
  REQUEST_TIMEOUT_MS: 1000,
}));

const userDto: UserDto = {
  id: 1,
  name: 'Worker',
  email: 'w@x.com',
  phone: null,
  country_code: '+880',
  image_url: 'https://cdn/x.jpg',
  role_id: 3,
  factory_id: 33,
  factory_name: 'Factory',
  department: 'HR',
  section: 'S',
  company_id: 'C1',
  designation: 'Operator',
  gender: 'F',
};

const noticeDto: NoticeDto = {
  id: 364,
  title: 'T',
  description: 'D',
  published_at: '2026-09-24T17:31:44+06:00',
  image_url: 'https://cdn/n.jpg',
  author: 'HR',
  departments: ['HR', 'Production'],
  factory_id: 33,
  seen: true,
};

describe('mappers: user and auth', () => {
  it('maps every user field to camelCase', () => {
    expect(mapUser(userDto)).toEqual({
      id: 1,
      name: 'Worker',
      email: 'w@x.com',
      phone: null,
      countryCode: '+880',
      imageUrl: 'https://cdn/x.jpg',
      roleId: 3,
      factoryId: 33,
      factoryName: 'Factory',
      department: 'HR',
      section: 'S',
      companyId: 'C1',
      designation: 'Operator',
      gender: 'F',
    });
  });

  it('maps a login/refresh response', () => {
    const session = mapAuthSession({
      token: '1|abc',
      token_type: 'Bearer',
      expires_at: '2027-02-12T10:00:00+00:00',
      user: userDto,
    });
    expect(session.token).toBe('1|abc');
    expect(session.expiresAt).toBe('2027-02-12T10:00:00+00:00');
    expect(session.user.id).toBe(1);
  });

  it('unwraps {data: X} and leaves a bare resource alone', () => {
    expect(unwrapResource({ data: userDto })).toBe(userDto);
    expect(unwrapResource(userDto)).toBe(userDto);
  });
});

describe('mappers: pagination', () => {
  it('exposes the cursor only while more pages exist', () => {
    const map = (n: number) => n * 2;
    expect(
      mapPage(
        {
          data: [1, 2],
          meta: { per_page: 2, has_more: true, next_cursor: 'c' },
        },
        map,
      ),
    ).toEqual({
      items: [2, 4],
      nextCursor: 'c',
    });
    expect(
      mapPage(
        { data: [1], meta: { per_page: 2, has_more: false, next_cursor: 'c' } },
        map,
      ).nextCursor,
    ).toBeNull();
    expect(mapPage({ data: [1] }, map).nextCursor).toBeNull();
  });
});

describe('mappers: content', () => {
  it('maps notices', () => {
    expect(mapNotice(noticeDto)).toEqual({
      id: 364,
      title: 'T',
      description: 'D',
      descriptionHtml: null,
      fromSuperAdmin: false,
      publishedAt: '2026-09-24T17:31:44+06:00',
      imageUrl: 'https://cdn/n.jpg',
      author: 'HR',
      departments: ['HR', 'Production'],
      factoryId: 33,
      seen: true,
    });
  });

  it('maps tips (category, link, survey)', () => {
    const tip = mapTip({
      ...noticeDto,
      image_url: null,
      category: { id: 1, name: 'Financial Literacy' },
      link: 'https://youtu.be/x',
      survey_id: 5,
    });
    expect(tip.category).toEqual({ id: 1, name: 'Financial Literacy' });
    expect(tip.link).toBe('https://youtu.be/x');
    expect(tip.surveyId).toBe(5);
    expect(tip.imageUrl).toBeNull();
    expect(
      mapTip({ ...noticeDto, category: null, link: null, survey_id: null })
        .category,
    ).toBeNull();
  });

  it('maps trainings', () => {
    const training = mapTraining({ ...noticeDto, link: null, survey_id: null });
    expect(training).toMatchObject({
      link: null,
      surveyId: null,
      factoryId: 33,
    });
  });
});

describe('mappers: surveys', () => {
  const summary = {
    id: 12,
    title: 'Quiz',
    published_at: '2026-01-01T00:00:00+00:00',
    ends_at: '2026-02-01T00:00:00+00:00',
    image_url: null,
    author: 'QA',
    question_count: 5,
    answered: true,
  };
  const questions = [
    {
      id: 11,
      text: 'Q?',
      options: [
        { value: 1, label: 'Yes' },
        { value: 2, label: 'No' },
      ],
    },
  ];

  it('maps a quiz summary; `answered` also drives `seen`', () => {
    expect(mapSurvey(summary)).toEqual({
      id: 12,
      title: 'Quiz',
      publishedAt: '2026-01-01T00:00:00+00:00',
      endsAt: '2026-02-01T00:00:00+00:00',
      imageUrl: null,
      author: 'QA',
      fromSuperAdmin: false,
      questionCount: 5,
      answered: true,
      seen: true,
    });
  });

  it('maps a quiz detail without any answer key', () => {
    const detail = mapSurveyDetail({ ...summary, answered: false, questions });
    expect(detail.seen).toBe(false);
    expect(detail.questions).toEqual([
      {
        id: 11,
        text: 'Q?',
        options: [
          { value: 1, label: 'Yes' },
          { value: 2, label: 'No' },
        ],
      },
    ]);
    expect(JSON.stringify(detail)).not.toMatch(/"answer"/);
  });

  it('maps satisfaction summaries and details', () => {
    const happy = {
      id: 3,
      title: 'Happy',
      published_at: 'p',
      ends_at: null,
      image_url: 'https://cdn/h.jpg',
      question_count: 2,
      answered: false,
    };
    expect(mapHappiness(happy)).toMatchObject({
      id: 3,
      endsAt: null,
      questionCount: 2,
      seen: false,
    });
    expect(mapHappinessDetail({ ...happy, questions }).questions[0].text).toBe(
      'Q?',
    );

    // A satisfaction question may have up to ten options, a skipped number included.
    const options = [1, 2, 4, 5, 6, 7, 8, 9, 10].map(value => ({
      value,
      label: `Option ${value}`,
    }));
    const wide = mapHappinessDetail({
      ...happy,
      questions: [{ id: 12, text: 'Food?', options }],
    });
    expect(wide.questions[0].options).toEqual(options);
  });

  it('maps answers to the wire format and attempt results back', () => {
    expect(toAnswerDtos([{ questionId: 11, option: 2 }])).toEqual([
      { question_id: 11, option: 2 },
    ]);
    expect(
      mapAttemptResult({
        score_percent: 80,
        passed: false,
        recorded: false,
        results: [{ question_id: 11, correct: true }],
      }),
    ).toEqual({
      scorePercent: 80,
      passed: false,
      recorded: false,
      results: [{ questionId: 11, correct: true }],
    });
  });
});

describe('mappers: tickets and badges', () => {
  it('maps a ticket', () => {
    expect(
      mapTicket({
        id: 263,
        number: 'RES-000263',
        topic: 'WorkingHours',
        title: 'T',
        details: 'D',
        status: 'open',
        anonymous: true,
        image_url: null,
        created_at: 'c',
        last_message_at: 'l',
      }),
    ).toEqual({
      id: 263,
      number: 'RES-000263',
      topic: 'WorkingHours',
      title: 'T',
      details: 'D',
      detailsHtml: null,
      fromSuperAdmin: false,
      status: 'open',
      anonymous: true,
      imageUrl: null,
      createdAt: 'c',
      lastMessageAt: 'l',
    });
  });

  it('maps messages, hiding the body of deleted ones', () => {
    const base = {
      id: 507,
      ticket_id: 263,
      sender: 'admin' as const,
      body: 'hi',
      is_deleted: false,
      edited_at: 'e',
      reply_to_id: 500,
      created_at: 'c',
    };
    expect(mapMessage(base)).toEqual({
      id: 507,
      ticketId: 263,
      sender: 'admin',
      body: 'hi',
      isDeleted: false,
      editedAt: 'e',
      replyToId: 500,
      createdAt: 'c',
    });
    expect(mapMessage({ ...base, body: null, is_deleted: true })).toMatchObject(
      { body: null, isDeleted: true },
    );
  });

  it('maps badges and defaults missing counters to 0', () => {
    expect(mapBadges({ notice: 2, ticket: 1 })).toEqual({
      notice: 2,
      tips: 0,
      quiz: 0,
      survey: 0,
      ticket: 1,
      training: 0,
      more: 0,
    });
  });
});

describe('mapLegacyPushItem', () => {
  const legacy = {
    id: '7',
    title: 'Old',
    description: 'Body',
    imageUrl: 'pic.jpg',
    author: 'HR',
    departments: 'HR,   Production',
    factory_id: '33',
    date: '2026-09-24 17:31:44',
  };

  it('splits the departments string', () => {
    expect(splitLegacyDepartments('ESG & Sustainability,       IT,  ')).toEqual(
      ['ESG & Sustainability', 'IT'],
    );
    expect(splitLegacyDepartments(null)).toEqual([]);
  });

  it('normalises a legacy notice (camel/legacy keys -> app model)', () => {
    expect(mapLegacyPushItem('ViewNoticeScreen', legacy)).toEqual({
      id: 7,
      title: 'Old',
      description: 'Body',
      descriptionHtml: null,
      fromSuperAdmin: false,
      publishedAt: '2026-09-24 17:31:44',
      imageUrl: 'http://host/images/pic.jpg',
      author: 'HR',
      departments: ['HR', 'Production'],
      factoryId: 33,
      seen: false,
    });
  });

  it('keeps absolute image URLs and maps missing ones to null', () => {
    expect(
      mapLegacyPushItem('ViewNoticeScreen', {
        ...legacy,
        imageUrl: 'https://cdn/a.png',
      }),
    ).toMatchObject({
      imageUrl: 'https://cdn/a.png',
    });
    expect(
      mapLegacyPushItem('ViewNoticeScreen', { ...legacy, imageUrl: null }),
    ).toMatchObject({ imageUrl: null });
  });

  it('normalises a legacy tip and training', () => {
    expect(
      mapLegacyPushItem('ViewTipScreen', {
        ...legacy,
        categoryId: 2,
        link: 'https://x',
        surveyId: null,
      }),
    ).toMatchObject({
      category: { id: 2, name: '' },
      link: 'https://x',
      surveyId: null,
    });
    expect(mapLegacyPushItem('ViewTipScreen', legacy)).toMatchObject({
      category: null,
    });
    expect(
      mapLegacyPushItem('ViewTrainingScreen', {
        ...legacy,
        link: 'https://y',
        surveyId: 4,
      }),
    ).toMatchObject({
      link: 'https://y',
      surveyId: 4,
    });
  });

  it('normalises legacy surveys (endDate -> endsAt)', () => {
    expect(
      mapLegacyPushItem('viewSurvey', {
        ...legacy,
        endDate: '2026-10-01 00:00:00',
        questions: [{}, {}],
      }),
    ).toMatchObject({
      id: 7,
      endsAt: '2026-10-01 00:00:00',
      questionCount: 2,
      answered: false,
    });
    expect(
      mapLegacyPushItem('viewHappySurvey', {
        ...legacy,
        endDate: null,
        happy_questions: [{}],
      }),
    ).toMatchObject({ endsAt: null, questionCount: 1, imageUrl: null });
  });

  it('normalises a legacy ticket (ticket_number, anonymus)', () => {
    expect(
      mapLegacyPushItem('ViewTicketScreen', {
        id: 9,
        ticket_number: 'RES-000009',
        topic: 'Food',
        title: 'T',
        details: 'D',
        status: 'closed',
        anonymus: 1,
        imageUrl: null,
        created_at: '2026-01-01 00:00:00',
      }),
    ).toEqual({
      id: 9,
      number: 'RES-000009',
      topic: 'Food',
      title: 'T',
      details: 'D',
      detailsHtml: null,
      fromSuperAdmin: false,
      status: 'closed',
      anonymous: true,
      imageUrl: null,
      createdAt: '2026-01-01 00:00:00',
      lastMessageAt: null,
    });
  });

  it('rejects unusable payloads', () => {
    expect(mapLegacyPushItem('ViewNoticeScreen', undefined)).toBeNull();
    expect(mapLegacyPushItem('ViewNoticeScreen', 'text')).toBeNull();
    expect(
      mapLegacyPushItem('ViewNoticeScreen', { title: 'no id' }),
    ).toBeNull();
    expect(mapLegacyPushItem('unknownScreen', legacy)).toBeNull();
    expect(mapLegacyPushItem(undefined, legacy)).toBeNull();
  });
});

describe('mappers: what the Super Admin posted', () => {
  it('flags notices, quizzes, surveys and grievances from the Super Admin', () => {
    expect(
      mapNotice({ ...noticeDto, from_super_admin: true }).fromSuperAdmin,
    ).toBe(true);
    expect(mapNotice(noticeDto).fromSuperAdmin).toBe(false);
    expect(
      mapSurvey({
        id: 12,
        title: 'Quiz',
        published_at: '2026-01-01T00:00:00+00:00',
        ends_at: null,
        image_url: null,
        author: 'QA',
        from_super_admin: true,
        question_count: 5,
        answered: false,
      }).fromSuperAdmin,
    ).toBe(true);
    expect(
      mapHappiness({
        id: 1,
        title: 'H',
        published_at: '2026-01-01T00:00:00+00:00',
        ends_at: null,
        image_url: null,
        from_super_admin: true,
        question_count: 1,
        answered: false,
      }).fromSuperAdmin,
    ).toBe(true);
    expect(
      mapTicket({
        id: 1,
        number: 'RES-000001',
        topic: 'Food',
        title: 'T',
        details: 'D',
        status: 'open',
        from_super_admin: true,
        anonymous: false,
        image_url: null,
        created_at: '2026-01-01T00:00:00+00:00',
        last_message_at: null,
      }).fromSuperAdmin,
    ).toBe(true);
  });

  it('reads the flag from a legacy push payload too', () => {
    expect(
      (
        mapLegacyPushItem('ViewNoticeScreen', {
          id: 3,
          title: 'N',
          description: 'D',
          date: '2026-01-01 10:00:00',
          by_platform: 1,
        }) as { fromSuperAdmin?: boolean }
      ).fromSuperAdmin,
    ).toBe(true);
    expect(
      (
        mapLegacyPushItem('ViewTicketScreen', {
          id: 3,
          ticket_number: 'RES-3',
          title: 'T',
          by_platform: '1',
        }) as { fromSuperAdmin?: boolean }
      ).fromSuperAdmin,
    ).toBe(true);
  });
});

describe('mappers: formatted text', () => {
  const ticket = {
    id: 1,
    number: 'RES-000001',
    topic: 'Safety',
    title: 'T',
    details: 'D',
    status: 'open',
    anonymous: false,
    image_url: null,
    created_at: '2026-09-24T17:31:44+06:00',
    last_message_at: null,
  };

  it('carries the formatted description and details when the API sends them', () => {
    const notice = mapNotice({
      ...noticeDto,
      description_html: '<p><strong>Hi</strong></p>',
    });
    expect(notice.descriptionHtml).toBe('<p><strong>Hi</strong></p>');
    expect(notice.description).toBe('D');

    expect(
      mapTicket({ ...ticket, details_html: '<p>Details</p>' }).detailsHtml,
    ).toBe('<p>Details</p>');
  });

  it('keeps working with an API that does not send them', () => {
    expect(mapNotice(noticeDto).descriptionHtml).toBeNull();
    expect(mapTicket(ticket).detailsHtml).toBeNull();
  });
});
