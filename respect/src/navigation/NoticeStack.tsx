import React from 'react';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Notice from '../screens/Notice';
import ViewNoticeScreen from '../screens/ViewNoticeScreen';
import { stackScreenOptions } from './screenOptions';
import type { NoticeStackParamList } from './types';

const Stack = createNativeStackNavigator<NoticeStackParamList>();

export default function NoticeStack() {
  const { t } = useTranslation();
  return (
    <Stack.Navigator
      screenOptions={{ ...stackScreenOptions(), headerTitle: t('Notice') }}
    >
      <Stack.Screen name="Notice" component={Notice} />
      <Stack.Screen name="ViewNoticeScreen" component={ViewNoticeScreen} />
    </Stack.Navigator>
  );
}
