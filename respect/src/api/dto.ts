/**
 * API v1 wire types (snake_case), exactly as documented in `respect-app-api/docs/API.md`.
 * They are converted to the app's camelCase models in ONE place: `mappers.ts`.
 */

export interface UserDto {
  id: number;
  name: string;
  email: string | null;
  phone: string | null;
  country_code: string | null;
  image_url: string | null;
  role_id: number;
  factory_id: number;
  factory_name: string | null;
  department: string | null;
  section: string | null;
  company_id: string | null;
  designation: string | null;
  gender: string | null;
}

export interface LoginResponseDto {
  token: string;
  token_type?: string;
  expires_at: string;
  user: UserDto;
}

export interface PageMetaDto {
  per_page: number;
  has_more: boolean;
  next_cursor: string | null;
}

export interface PageDto<T> {
  data: T[];
  meta?: PageMetaDto;
}

export interface NoticeDto {
  id: number;
  title: string;
  description: string;
  /** The same text with formatting; null for text written without. Older API versions omit it. */
  description_html?: string | null;
  published_at: string;
  image_url: string | null;
  author: string | null;
  departments: string[];
  factory_id: number;
  /** Posted by the Super Admin. */
  from_super_admin?: boolean;
  seen: boolean;
}

export interface TipDto extends NoticeDto {
  category: { id: number; name: string } | null;
  link: string | null;
  survey_id: number | null;
}

export interface TrainingDto extends NoticeDto {
  link: string | null;
  survey_id: number | null;
}

export interface OptionDto {
  value: number;
  label: string;
}

export interface QuestionDto {
  id: number;
  text: string;
  options: OptionDto[];
}

export interface SurveySummaryDto {
  id: number;
  title: string;
  published_at: string;
  ends_at: string | null;
  image_url: string | null;
  author: string | null;
  from_super_admin?: boolean;
  question_count: number;
  answered: boolean;
}

export interface SurveyDetailDto extends SurveySummaryDto {
  questions: QuestionDto[];
}

export interface HappinessSummaryDto {
  id: number;
  title: string;
  published_at: string;
  ends_at: string | null;
  image_url: string | null;
  from_super_admin?: boolean;
  question_count: number;
  answered: boolean;
}

export interface HappinessDetailDto extends HappinessSummaryDto {
  questions: QuestionDto[];
}

export interface AnswerDto {
  question_id: number;
  option: number;
}

export interface AttemptResultDto {
  score_percent: number;
  passed: boolean;
  recorded: boolean;
  results: { question_id: number; correct: boolean }[];
}

export interface TicketDto {
  id: number;
  number: string;
  topic: string;
  title: string;
  details: string;
  /** The details with formatting, when the dashboard wrote them; null otherwise. */
  details_html?: string | null;
  /** A grievance the Super Admin opened for this worker. */
  from_super_admin?: boolean;
  status: string;
  anonymous: boolean;
  image_url: string | null;
  created_at: string;
  last_message_at: string | null;
}

export interface MessageDto {
  id: number;
  ticket_id: number;
  sender: 'admin' | 'user';
  body: string | null;
  is_deleted: boolean;
  edited_at: string | null;
  reply_to_id: number | null;
  created_at: string;
}

export interface BadgesDto {
  notice: number;
  tips: number;
  quiz: number;
  survey: number;
  ticket: number;
  training: number;
  more: number;
}

/** The error body of every non-2xx response. */
export interface ErrorBodyDto {
  message?: string;
  code?: string;
  errors?: Record<string, string[]>;
  request_id?: string;
}
