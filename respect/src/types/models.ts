/** Domain models used by the app (camelCase). Converted from the API DTOs in `api/mappers.ts`. */

export type ID = number;

export interface User {
  id: ID;
  name: string;
  email: string | null;
  phone: string | null;
  countryCode: string | null;
  imageUrl: string | null;
  roleId: number;
  factoryId: ID;
  factoryName: string | null;
  department: string | null;
  section: string | null;
  companyId: string | null;
  designation: string | null;
  gender: string | null;
}

/** What a successful login / token refresh returns. */
export interface AuthSession {
  token: string;
  /** ISO-8601 time at which the token stops working. */
  expiresAt: string;
  user: User;
}

/** The fields `useFeed` needs from any list item. */
export interface FeedBase {
  id: ID;
  /** Notices/tips/trainings: opened; surveys/happiness: answered. Drives the unread dot. */
  seen?: boolean;
}

/** Fields shared by notices, tips and trainings. */
export interface FactoryContent extends FeedBase {
  title: string;
  description: string;
  /** The description with its formatting (headings, bold, lists, links…), when it was written with any. */
  descriptionHtml?: string | null;
  /** ISO-8601 with UTC offset (legacy push payloads: `YYYY-MM-DD HH:mm:ss`). */
  publishedAt: string;
  imageUrl: string | null;
  author: string | null;
  departments: string[];
  factoryId: ID;
  /** Posted by the Super Admin (the app labels it). */
  fromSuperAdmin?: boolean;
  seen: boolean;
}

export type Notice = FactoryContent;

export interface TipCategory {
  id: number;
  name: string;
}

export interface Tip extends FactoryContent {
  category: TipCategory | null;
  link: string | null;
  surveyId: ID | null;
}

export interface Training extends FactoryContent {
  link: string | null;
  surveyId: ID | null;
}

export interface AnswerOption {
  /** The value sent back to the server (quizzes: 1-based position, happiness: 1..5). */
  value: number;
  label: string;
}

export interface Question {
  id: ID;
  text: string;
  options: AnswerOption[];
}

/** A quiz in a list. */
export interface Survey extends FeedBase {
  title: string;
  publishedAt: string;
  endsAt: string | null;
  imageUrl: string | null;
  author: string | null;
  fromSuperAdmin?: boolean;
  questionCount: number;
  answered: boolean;
  seen: boolean;
}

export interface SurveyDetail extends Survey {
  questions: Question[];
}

/** A satisfaction survey in a list. */
export interface Happiness extends FeedBase {
  title: string;
  publishedAt: string;
  endsAt: string | null;
  imageUrl: string | null;
  fromSuperAdmin?: boolean;
  questionCount: number;
  answered: boolean;
  seen: boolean;
}

export interface HappinessDetail extends Happiness {
  questions: Question[];
}

export interface AnswerInput {
  questionId: ID;
  option: number;
}

export interface AttemptResult {
  scorePercent: number;
  passed: boolean;
  recorded: boolean;
  results: { questionId: ID; correct: boolean }[];
}

export interface Ticket extends FeedBase {
  /** Human readable number, e.g. `RES-000263`. */
  number: string;
  topic: string;
  title: string;
  details: string;
  /** The details with formatting, when the dashboard wrote them. */
  detailsHtml?: string | null;
  /** A grievance the Super Admin opened for this worker. */
  fromSuperAdmin?: boolean;
  status: 'open' | 'closed' | string;
  anonymous: boolean;
  imageUrl: string | null;
  createdAt: string;
  lastMessageAt: string | null;
}

export interface TicketMessage {
  id: ID;
  ticketId: ID;
  sender: 'admin' | 'user';
  /** Null when the message was deleted. */
  body: string | null;
  isDeleted: boolean;
  editedAt: string | null;
  replyToId: ID | null;
  createdAt: string;
}

/** Tab badge counters; the names are the API's counter names. */
export interface NotificationCounts {
  notice: number;
  tips: number;
  quiz: number;
  survey: number;
  ticket: number;
  training: number;
  more: number;
}

export type CounterName = keyof NotificationCounts;

/** Content kinds that can be marked as opened (the API path segment). */
export type SeenType = 'notices' | 'tips' | 'trainings';

/** One page of a cursor-paginated list. `nextCursor` is null on the last page. */
export interface Page<T> {
  items: T[];
  nextCursor: string | null;
}
