import React from 'react';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { useTranslation } from 'react-i18next';
import AntDesign from 'react-native-vector-icons/AntDesign';
import Entypo from 'react-native-vector-icons/Entypo';
import FontAwesome from 'react-native-vector-icons/FontAwesome';
import MaterialCommunityIcons from 'react-native-vector-icons/MaterialCommunityIcons';
import MaterialIcons from 'react-native-vector-icons/MaterialIcons';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import type { CounterName } from '../types/models';
import { colors } from '../theme';
import HomeStack from './HomeStack';
import NoticeStack from './NoticeStack';
import TipsStack from './TipsStack';
import TicketStack from './TicketStack';
import MoreStack from './MoreStack';
import type { TabParamList } from './types';

const Tab = createBottomTabNavigator<TabParamList>();

const badge = (count: number) => (count > 0 ? count : undefined);

/** Icon renderer for a tab. */
const icon =
  (Icon: typeof MaterialIcons, name: string) =>
  ({ color, size }: { color: string; size: number }) =>
    <Icon name={name} size={size} color={color} />;

export default function MainTabs() {
  const { t } = useTranslation();
  const { counts, flush } = useNotificationCounts();

  /** Opening a tab clears its badge. */
  const clearOnFocus = (counter: CounterName) => ({
    focus: () => flush(counter),
  });

  return (
    <Tab.Navigator
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: colors.primary,
        tabBarInactiveTintColor: colors.textSubtle,
      }}
    >
      <Tab.Screen
        name="home"
        component={HomeStack}
        options={{
          tabBarLabel: t('home'),
          tabBarIcon: icon(MaterialIcons, 'home'),
        }}
      />
      <Tab.Screen
        name="Notice"
        component={NoticeStack}
        listeners={clearOnFocus('notice')}
        options={{
          tabBarLabel: t('Notice'),
          tabBarIcon: icon(AntDesign, 'notification'),
          tabBarBadge: badge(counts.notice),
        }}
      />
      <Tab.Screen
        name="Tips"
        component={TipsStack}
        listeners={clearOnFocus('tips')}
        options={{
          tabBarLabel: t('Tips'),
          tabBarIcon: icon(MaterialCommunityIcons, 'lightbulb-on'),
          tabBarBadge: badge(counts.tips),
        }}
      />
      <Tab.Screen
        name="Grievances"
        component={TicketStack}
        listeners={clearOnFocus('ticket')}
        options={{
          tabBarLabel: t('Grievances'),
          tabBarIcon: icon(FontAwesome, 'ticket'),
          tabBarBadge: badge(counts.ticket),
        }}
      />
      <Tab.Screen
        name="More"
        component={MoreStack}
        listeners={clearOnFocus('more')}
        options={{
          tabBarLabel: t('More'),
          tabBarIcon: icon(Entypo, 'menu'),
          tabBarBadge: badge(counts.more),
        }}
      />
    </Tab.Navigator>
  );
}
