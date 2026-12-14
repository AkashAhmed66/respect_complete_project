import type { ImageSourcePropType } from 'react-native';
import type { BottomTabNavigationProp } from '@react-navigation/bottom-tabs';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import type { HomeStackParamList, TabParamList } from '../../navigation/types';
import type { NotificationCounts } from '../../types/models';

export interface ServiceNavigation {
  stack: NativeStackNavigationProp<HomeStackParamList, 'home'>;
  tabs: BottomTabNavigationProp<TabParamList>;
}

export interface ServiceTile {
  key: string;
  /** i18n key of the label. */
  labelKey: string;
  image: ImageSourcePropType;
  color: string;
  /** Navigate to the section: a tab switch or a Home stack screen. */
  go: (navigation: ServiceNavigation) => void;
  badge: keyof NotificationCounts;
}

export const SERVICE_TILES: readonly ServiceTile[] = [
  {
    key: 'notice',
    labelKey: 'Notice',
    image: require('../../assets/images/Announcement.jpg'),
    color: '#c04525',
    go: ({ tabs }) => tabs.navigate('Notice', { screen: 'Notice' }),
    badge: 'notice',
  },
  {
    key: 'tips',
    labelKey: 'Tips',
    image: require('../../assets/images/lamp.jpg'),
    color: '#00bf63',
    go: ({ tabs }) => tabs.navigate('Tips', { screen: 'Tips' }),
    badge: 'tips',
  },
  {
    key: 'training',
    labelKey: 'Training',
    image: require('../../assets/images/presentation.jpg'),
    color: '#0240b8',
    go: ({ stack }) => stack.navigate('trainings'),
    badge: 'training',
  },
  {
    key: 'grievances',
    labelKey: 'Grievances',
    image: require('../../assets/images/alert1.jpg'),
    color: '#ff3131',
    go: ({ tabs }) => tabs.navigate('Grievances', { screen: 'ticket' }),
    badge: 'ticket',
  },
  {
    key: 'quiz',
    labelKey: 'QuizLearn',
    image: require('../../assets/images/quiz141.jpg'),
    color: '#e99800',
    go: ({ stack }) => stack.navigate('survey'),
    badge: 'quiz',
  },
  {
    key: 'survey',
    labelKey: 'survey',
    image: require('../../assets/images/rate.jpg'),
    color: '#00adb5',
    go: ({ stack }) => stack.navigate('happySurvey'),
    badge: 'survey',
  },
];
