import React from 'react';
import { StyleSheet, View } from 'react-native';
import {
  createBottomTabNavigator,
  type BottomTabBarProps,
} from '@react-navigation/bottom-tabs';
import { useTranslation } from 'react-i18next';
import { FloatingTabBar } from './FloatingTabBar';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import type { CounterName } from '../types/models';
import { colors, lazyStyles } from '../theme';
import HomeStack from './HomeStack';
import NoticeStack from './NoticeStack';
import TipsStack from './TipsStack';
import TicketStack from './TicketStack';
import MoreStack from './MoreStack';
import type { TabParamList } from './types';

const Tab = createBottomTabNavigator<TabParamList>();

const renderTabBar = (props: BottomTabBarProps) => (
  <FloatingTabBar {...props} />
);

const styles = lazyStyles(() =>
  StyleSheet.create({
    root: { flex: 1, backgroundColor: colors.canvas },
  }),
);

const badge = (count: number) => (count > 0 ? count : undefined);

export default function MainTabs() {
  const { t } = useTranslation();
  const { counts, flush } = useNotificationCounts();

  /** Opening a tab clears its badge. */
  const clearOnFocus = (counter: CounterName) => ({
    focus: () => flush(counter),
  });

  return (
    // Painted with the page colour: the strip around the floating tab bar is otherwise the phone's own
    // window background (a light grey on Android), which showed as a grey band.
    <View style={styles.root}>
      <Tab.Navigator
        tabBar={renderTabBar}
        screenOptions={{
          headerShown: false,
          sceneStyle: { backgroundColor: colors.canvas },
        }}
      >
        <Tab.Screen
          name="home"
          component={HomeStack}
          options={{
            tabBarLabel: t('homeTab'),
          }}
        />
        <Tab.Screen
          name="Notice"
          component={NoticeStack}
          listeners={clearOnFocus('notice')}
          options={{
            tabBarLabel: t('Notice'),
            tabBarBadge: badge(counts.notice),
          }}
        />
        <Tab.Screen
          name="Tips"
          component={TipsStack}
          listeners={clearOnFocus('tips')}
          options={{
            tabBarLabel: t('Tips'),
            tabBarBadge: badge(counts.tips),
          }}
        />
        <Tab.Screen
          name="Grievances"
          component={TicketStack}
          listeners={clearOnFocus('ticket')}
          options={{
            tabBarLabel: t('Grievances'),
            tabBarBadge: badge(counts.ticket),
          }}
        />
        <Tab.Screen
          name="More"
          component={MoreStack}
          listeners={clearOnFocus('more')}
          options={{
            tabBarLabel: t('More'),
            tabBarBadge: badge(counts.more),
          }}
        />
      </Tab.Navigator>
    </View>
  );
}
