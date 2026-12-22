/**
 * The ONE place where API DTOs (snake_case) become app models (camelCase).
 * Also normalises the dashboard's legacy push payload (`mapLegacyPushItem`).
 */
import { LEGACY_IMAGE_BASE_URL } from '../config/env';
import type {
  AnswerDto,
  AttemptResultDto,
  BadgesDto,
  HappinessDetailDto,
  HappinessSummaryDto,
  LoginResponseDto,
  MessageDto,
  NoticeDto,
  OptionDto,
  PageDto,
  QuestionDto,
  SurveyDetailDto,
  SurveySummaryDto,
  TicketDto,
  TipDto,
  TrainingDto,
  UserDto,
} from './dto';
import type {
  AnswerInput,
  AnswerOption,
  AttemptResult,
  AuthSession,
  Happiness,
  HappinessDetail,
  ID,
  Notice,
  NotificationCounts,
  Page,
  Question,
  Survey,
  SurveyDetail,
  Ticket,
  TicketMessage,
  Tip,
  Training,
  User,
} from '../types/models';

/** Some endpoints may answer `{data: X}` instead of a bare `X`; accept both. */
export function unwrapResource<T extends object>(payload: T | { data: T }): T {
  if (
    payload !== null &&
    typeof payload === 'object' &&
    'data' in payload &&
    payload.data !== null &&
    typeof payload.data === 'object' &&
    !Array.isArray(payload.data)
  ) {
    return payload.data as T;
  }
  return payload as T;
}

export function mapUser(dto: UserDto): User {
  return {
    id: dto.id,
    name: dto.name,
    email: dto.email ?? null,
    phone: dto.phone ?? null,
    countryCode: dto.country_code ?? null,
    imageUrl: dto.image_url ?? null,
    roleId: dto.role_id,
    factoryId: dto.factory_id,
    factoryName: dto.factory_name ?? null,
    department: dto.department ?? null,
    section: dto.section ?? null,
    companyId: dto.company_id ?? null,
    designation: dto.designation ?? null,
    gender: dto.gender ?? null,
  };
}

export function mapAuthSession(dto: LoginResponseDto): AuthSession {
  return {
    token: dto.token,
    expiresAt: dto.expires_at,
    user: mapUser(dto.user),
  };
}

export function mapPage<D, T>(
  payload: PageDto<D>,
  map: (dto: D) => T,
): Page<T> {
  const items = (payload.data ?? []).map(map);
  const meta = payload.meta;
  const nextCursor =
    meta && meta.has_more && meta.next_cursor ? meta.next_cursor : null;
  return { items, nextCursor };
}

export function mapNotice(dto: NoticeDto): Notice {
  return {
    id: dto.id,
    title: dto.title,
    description: dto.description,
    descriptionHtml: dto.description_html ?? null,
    publishedAt: dto.published_at,
    imageUrl: dto.image_url ?? null,
    author: dto.author ?? null,
    departments: dto.departments ?? [],
    factoryId: dto.factory_id,
    fromSuperAdmin: dto.from_super_admin === true,
    seen: dto.seen === true,
  };
}

export function mapTip(dto: TipDto): Tip {
  return {
    ...mapNotice(dto),
    category: dto.category
      ? { id: dto.category.id, name: dto.category.name }
      : null,
    link: dto.link ?? null,
    surveyId: dto.survey_id ?? null,
  };
}

export function mapTraining(dto: TrainingDto): Training {
  return {
    ...mapNotice(dto),
    link: dto.link ?? null,
    surveyId: dto.survey_id ?? null,
  };
}

function mapOption(dto: OptionDto): AnswerOption {
  return { value: dto.value, label: dto.label };
}

function mapQuestion(dto: QuestionDto): Question {
  return {
    id: dto.id,
    text: dto.text,
    options: (dto.options ?? []).map(mapOption),
  };
}

export function mapSurvey(dto: SurveySummaryDto): Survey {
  return {
    id: dto.id,
    title: dto.title,
    publishedAt: dto.published_at,
    endsAt: dto.ends_at ?? null,
    imageUrl: dto.image_url ?? null,
    author: dto.author ?? null,
    fromSuperAdmin: dto.from_super_admin === true,
    questionCount: dto.question_count,
    answered: dto.answered === true,
    seen: dto.answered === true,
  };
}

export function mapSurveyDetail(dto: SurveyDetailDto): SurveyDetail {
  return {
    ...mapSurvey(dto),
    questions: (dto.questions ?? []).map(mapQuestion),
  };
}

export function mapHappiness(dto: HappinessSummaryDto): Happiness {
  return {
    id: dto.id,
    title: dto.title,
    publishedAt: dto.published_at,
    endsAt: dto.ends_at ?? null,
    imageUrl: dto.image_url ?? null,
    fromSuperAdmin: dto.from_super_admin === true,
    questionCount: dto.question_count,
    answered: dto.answered === true,
    seen: dto.answered === true,
  };
}

export function mapHappinessDetail(dto: HappinessDetailDto): HappinessDetail {
  return {
    ...mapHappiness(dto),
    questions: (dto.questions ?? []).map(mapQuestion),
  };
}

export function toAnswerDtos(answers: AnswerInput[]): AnswerDto[] {
  return answers.map(answer => ({
    question_id: answer.questionId,
    option: answer.option,
  }));
}

export function mapAttemptResult(dto: AttemptResultDto): AttemptResult {
  return {
    scorePercent: dto.score_percent,
    passed: dto.passed === true,
    recorded: dto.recorded === true,
    results: (dto.results ?? []).map(result => ({
      questionId: result.question_id,
      correct: result.correct === true,
    })),
  };
}

export function mapTicket(dto: TicketDto): Ticket {
  return {
    id: dto.id,
    number: dto.number,
    topic: dto.topic,
    title: dto.title,
    details: dto.details,
    detailsHtml: dto.details_html ?? null,
    fromSuperAdmin: dto.from_super_admin === true,
    status: dto.status,
    anonymous: dto.anonymous === true,
    imageUrl: dto.image_url ?? null,
    createdAt: dto.created_at,
    lastMessageAt: dto.last_message_at ?? null,
  };
}

export function mapMessage(dto: MessageDto): TicketMessage {
  return {
    id: dto.id,
    ticketId: dto.ticket_id,
    sender: dto.sender,
    body: dto.is_deleted ? null : dto.body ?? null,
    isDeleted: dto.is_deleted === true,
    editedAt: dto.edited_at ?? null,
    replyToId: dto.reply_to_id ?? null,
    createdAt: dto.created_at,
  };
}

export function mapBadges(dto: Partial<BadgesDto>): NotificationCounts {
  return {
    notice: dto.notice ?? 0,
    tips: dto.tips ?? 0,
    quiz: dto.quiz ?? 0,
    survey: dto.survey ?? 0,
    ticket: dto.ticket ?? 0,
    training: dto.training ?? 0,
    more: dto.more ?? 0,
  };
}

/* ---------------------------------------------------------------------------------------------
 * Legacy push payload
 *
 * The dashboard still sends `data.item` as the OLD item JSON: camelCase `imageUrl` (a file name),
 * `factory_id`, a comma separated `departments` string, `date`, `endDate`, `ticket_number`,
 * `anonymus`, ... These helpers turn it into the app models so detail screens keep working.
 * ------------------------------------------------------------------------------------------- */

type Raw = Record<string, unknown>;

const isRaw = (value: unknown): value is Raw =>
  value !== null && typeof value === 'object' && !Array.isArray(value);

const str = (value: unknown): string | null =>
  typeof value === 'string'
    ? value
    : typeof value === 'number'
    ? String(value)
    : null;

const num = (value: unknown): number | null => {
  const n =
    typeof value === 'string' && value.trim() !== '' ? Number(value) : value;
  return typeof n === 'number' && Number.isFinite(n) ? n : null;
};

const truthy = (value: unknown): boolean =>
  value === true || value === 1 || value === '1' || value === 'true';

/** Absolute URLs pass through; legacy file names are resolved against the old image folder. */
function legacyImage(value: unknown): string | null {
  const path = str(value);
  if (!path) {
    return null;
  }
  if (/^https?:\/\//i.test(path)) {
    return path;
  }
  return `${LEGACY_IMAGE_BASE_URL}/${path.replace(/^\/+/, '')}`;
}

/** The old API stored departments as one comma separated string with uneven spacing. */
export function splitLegacyDepartments(value: unknown): string[] {
  if (Array.isArray(value)) {
    return value.filter(
      (part): part is string => typeof part === 'string' && part.trim() !== '',
    );
  }
  const text = str(value);
  return text
    ? text
        .split(',')
        .map(part => part.trim())
        .filter(Boolean)
    : [];
}

function legacyBase(raw: Raw): Notice | null {
  const id = num(raw.id);
  if (id === null) {
    return null;
  }
  return {
    id,
    title: str(raw.title) ?? '',
    description: str(raw.description) ?? '',
    descriptionHtml: str(raw.description_html),
    publishedAt: str(raw.date) ?? '',
    imageUrl: legacyImage(raw.imageUrl),
    author: str(raw.author),
    departments: splitLegacyDepartments(raw.departments),
    factoryId: num(raw.factory_id) ?? 0,
    fromSuperAdmin: truthy(raw.by_platform),
    seen: false,
  };
}

function legacySurveyId(raw: Raw): ID | null {
  return num(raw.surveyId);
}

export type LegacyPushItem =
  | Notice
  | Tip
  | Training
  | Survey
  | Happiness
  | Ticket;

/**
 * Normalise a push payload item for the route `screen`. Returns null when the payload is not a
 * usable item for that screen (the caller then ignores the push).
 */
export function mapLegacyPushItem(
  screen: string | undefined,
  raw: unknown,
): LegacyPushItem | null {
  if (!isRaw(raw)) {
    return null;
  }
  switch (screen) {
    case 'ViewNoticeScreen':
      return legacyBase(raw);
    case 'ViewTipScreen': {
      const base = legacyBase(raw);
      if (!base) {
        return null;
      }
      const categoryId = num(raw.categoryId);
      return {
        ...base,
        category: categoryId === null ? null : { id: categoryId, name: '' },
        link: str(raw.link),
        surveyId: legacySurveyId(raw),
      };
    }
    case 'ViewTrainingScreen': {
      const base = legacyBase(raw);
      return base
        ? { ...base, link: str(raw.link), surveyId: legacySurveyId(raw) }
        : null;
    }
    case 'viewSurvey': {
      const id = num(raw.id);
      if (id === null) {
        return null;
      }
      const questions = Array.isArray(raw.questions) ? raw.questions.length : 0;
      return {
        id,
        title: str(raw.title) ?? '',
        publishedAt: str(raw.date) ?? '',
        endsAt: str(raw.endDate),
        imageUrl: legacyImage(raw.imageUrl),
        author: str(raw.author),
        questionCount: questions,
        answered: false,
        seen: false,
      };
    }
    case 'viewHappySurvey': {
      const id = num(raw.id);
      if (id === null) {
        return null;
      }
      const questions = Array.isArray(raw.happy_questions)
        ? raw.happy_questions.length
        : 0;
      return {
        id,
        title: str(raw.title) ?? '',
        publishedAt: str(raw.date) ?? '',
        endsAt: str(raw.endDate),
        imageUrl: null,
        questionCount: questions,
        answered: false,
        seen: false,
      };
    }
    case 'ViewTicketScreen': {
      const id = num(raw.id);
      if (id === null) {
        return null;
      }
      return {
        id,
        number: str(raw.ticket_number) ?? '',
        topic: str(raw.topic) ?? '',
        title: str(raw.title) ?? '',
        details: str(raw.details) ?? '',
        detailsHtml: str(raw.details_html),
        fromSuperAdmin: truthy(raw.by_platform),
        status: str(raw.status) ?? 'open',
        anonymous: truthy(raw.anonymus),
        imageUrl: legacyImage(raw.imageUrl),
        createdAt: str(raw.created_at) ?? '',
        lastMessageAt: null,
      };
    }
    default:
      return null;
  }
}
