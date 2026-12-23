import React from 'react';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Homescreen from '../screens/Homescreen';
import ViewTicketScreen from '../screens/ViewTicketScreen';
import ChangeLanguage from '../screens/ChangeLanguage';
import { headerlessContentStyle, stackScreenOptions } from './screenOptions';
import { sharedContentScreens } from './sharedScreens';
import type { HomeStackParamList } from './types';

const Stack = createNativeStackNavigator<HomeStackParamList>();

export default function HomeStack() {
  const { t } = useTranslation();
  return (
    <Stack.Navigator screenOptions={stackScreenOptions()}>
      <Stack.Screen
        name="home"
        component={Homescreen}
        options={{ headerShown: false, contentStyle: headerlessContentStyle() }}
      />
      {sharedContentScreens(Stack, t)}
      <Stack.Screen
        name="ViewTicketScreen"
        component={ViewTicketScreen}
        options={{ headerTitle: t('Grievances') }}
      />
      <Stack.Screen
        name="changeLanguage"
        component={ChangeLanguage}
        options={{ headerTitle: t('Language') }}
      />
    </Stack.Navigator>
  );
}
