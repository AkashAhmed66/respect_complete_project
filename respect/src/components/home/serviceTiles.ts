import type { BottomTabNavigationProp } from '@react-navigation/bottom-tabs';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import type { HomeStackParamList, TabParamList } from '../../navigation/types';
import type { NotificationCounts } from '../../types/models';
import { feature } from '../../theme';

export interface ServiceNavigation {
  stack: NativeStackNavigationProp<HomeStackParamList, 'home'>;
  tabs: BottomTabNavigationProp<TabParamList>;
}

export interface ServiceTile {
  key: string;
  /** i18n key of the label. */
  labelKey: string;
  /** MaterialCommunityIcons name. */
  icon: string;
  color: string;
  /** Navigate to the section: a tab switch or a Home stack screen. */
  go: (navigation: ServiceNavigation) => void;
  badge: keyof NotificationCounts;
}

/** The six tiles. A function, because the colours depend on the light or dark scheme. */
export const serviceTiles = (): readonly ServiceTile[] => [
  {
    key: 'notice',
    labelKey: 'Notice',
    icon: 'bullhorn',
    color: feature.notice,
    go: ({ tabs }) => tabs.navigate('Notice', { screen: 'Notice' }),
    badge: 'notice',
  },
  {
    key: 'tips',
    labelKey: 'Tips',
    icon: 'lightbulb-on',
    color: feature.tips,
    go: ({ tabs }) => tabs.navigate('Tips', { screen: 'Tips' }),
    badge: 'tips',
  },
  {
    key: 'training',
    labelKey: 'Training',
    icon: 'school',
    color: feature.training,
    go: ({ stack }) => stack.navigate('trainings'),
    badge: 'training',
  },
  {
    key: 'grievances',
    labelKey: 'Grievances',
    icon: 'message-alert',
    color: feature.grievance,
    go: ({ tabs }) => tabs.navigate('Grievances', { screen: 'ticket' }),
    badge: 'ticket',
  },
  {
    key: 'quiz',
    labelKey: 'QuizLearn',
    icon: 'head-lightbulb',
    color: feature.quiz,
    go: ({ stack }) => stack.navigate('survey'),
    badge: 'quiz',
  },
  {
    key: 'survey',
    labelKey: 'survey',
    icon: 'emoticon-happy',
    color: feature.survey,
    go: ({ stack }) => stack.navigate('happySurvey'),
    badge: 'survey',
  },
];
