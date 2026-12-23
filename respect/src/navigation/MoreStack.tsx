import React from 'react';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import MyProfile from '../screens/MyProfile';
import ViewProfile from '../screens/ViewProfile';
import ChangeProfile from '../screens/ChangeProfile';
import ChangePassword from '../screens/ChangePassword';
import SettingsScreen from '../screens/SettingsScreen';
import ChangeLanguage from '../screens/ChangeLanguage';
import ChangeTheme from '../screens/ChangeTheme';
import { stackScreenOptions } from './screenOptions';
import { sharedContentScreens } from './sharedScreens';
import type { MoreStackParamList } from './types';

const Stack = createNativeStackNavigator<MoreStackParamList>();

export default function MoreStack() {
  const { t } = useTranslation();
  return (
    <Stack.Navigator screenOptions={stackScreenOptions()}>
      <Stack.Screen
        name="myprofile"
        component={MyProfile}
        options={{ headerTitle: t('MyProfile') }}
      />
      <Stack.Screen
        name="profile"
        component={ViewProfile}
        options={{ headerTitle: t('MyProfile') }}
      />
      <Stack.Screen
        name="changeProfile"
        component={ChangeProfile}
        options={{ headerTitle: t('ChangeProfile') }}
      />
      <Stack.Screen
        name="changePassword"
        component={ChangePassword}
        options={{ headerTitle: t('ChangePass') }}
      />
      <Stack.Screen
        name="settings"
        component={SettingsScreen}
        options={{ headerTitle: t('Setting') }}
      />
      <Stack.Screen
        name="changeLanguage"
        component={ChangeLanguage}
        options={{ headerTitle: t('Language') }}
      />
      <Stack.Screen
        name="changeTheme"
        component={ChangeTheme}
        options={{ headerTitle: t('themeTitle') }}
      />
      {sharedContentScreens(Stack, t)}
    </Stack.Navigator>
  );
}
