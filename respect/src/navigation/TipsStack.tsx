import React from 'react';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import TipsScreen from '../screens/TipsScScreen';
import ViewTipScreen from '../screens/ViewTipScreen';
import { stackScreenOptions } from './screenOptions';
import type { TipsStackParamList } from './types';

const Stack = createNativeStackNavigator<TipsStackParamList>();

export default function TipsStack() {
  const { t } = useTranslation();
  return (
    <Stack.Navigator
      screenOptions={{ ...stackScreenOptions(), headerTitle: t('Tips') }}
    >
      <Stack.Screen name="Tips" component={TipsScreen} />
      <Stack.Screen name="ViewTipScreen" component={ViewTipScreen} />
    </Stack.Navigator>
  );
}
