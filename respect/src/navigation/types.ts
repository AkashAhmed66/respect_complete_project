import type { NavigatorScreenParams } from '@react-navigation/native';
import type {
  Happiness,
  Notice,
  Survey,
  Ticket,
  Tip,
  Training,
} from '../types/models';

/**
 * Route names are kept stable because the server's push payload targets them
 * directly (`screen: 'ViewNoticeScreen'`, `'survey'`, `'happySurvey'`, …).
 */

/** Screens that are reachable from more than one tab. */
export type SharedContentParamList = {
  ViewNoticeScreen: Notice;
  ViewTipScreen: Tip;
  ViewTrainingScreen: Training;
  /** The quizzes / surveys list. */
  survey: undefined;
  viewSurvey: Survey;
  submitedSurvey: undefined;
  SurveySubmit: { score: number };
  /** The satisfaction (happiness) surveys list. */
  happySurvey: undefined;
  viewHappySurvey: Happiness;
  submitedSurveyHappy: undefined;
  happySubmitted: undefined;
  /** The trainings list. */
  trainings: undefined;
};

export type HomeStackParamList = SharedContentParamList & {
  home: undefined;
  ViewTicketScreen: Ticket;
  changeLanguage: undefined;
};

export type NoticeStackParamList = {
  Notice: undefined;
  ViewNoticeScreen: Notice;
};

export type TipsStackParamList = {
  Tips: undefined;
  ViewTipScreen: Tip;
};

export type TicketStackParamList = {
  ticket: undefined;
  createTicket: undefined;
  ViewTicketScreen: Ticket;
  ticketSubmitSuccess: { number?: string } | undefined;
};

export type MoreStackParamList = SharedContentParamList & {
  myprofile: undefined;
  profile: undefined;
  changeProfile: undefined;
  changePassword: undefined;
  settings: undefined;
  changeLanguage: undefined;
};

export type TabParamList = {
  home: NavigatorScreenParams<HomeStackParamList> | undefined;
  Notice: NavigatorScreenParams<NoticeStackParamList> | undefined;
  Tips: NavigatorScreenParams<TipsStackParamList> | undefined;
  Grievances: NavigatorScreenParams<TicketStackParamList> | undefined;
  More: NavigatorScreenParams<MoreStackParamList> | undefined;
};

export type AuthStackParamList = {
  loginphone: undefined;
  loginemail: undefined;
  forget: undefined;
  saveLogin: undefined;
  changeLanguage: undefined;
};

/** The one-time intro shown after the first sign-in. */
export type OnboardingStackParamList = {
  onboarding: undefined;
  changeLanguage: undefined;
};

/** The root navigator shows either the auth stack or the main tabs. */
export type RootParamList = AuthStackParamList & TabParamList;

declare global {
  namespace ReactNavigation {
    interface RootParamList extends TabParamList, AuthStackParamList {}
  }
}
