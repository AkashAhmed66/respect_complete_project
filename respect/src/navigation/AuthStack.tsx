import React from 'react';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import LoginPhoneScreen from '../screens/LoginPhoneScreen';
import LoginEmailScreen from '../screens/LoginEmailScreen';
import ForgetPassScreen from '../screens/ForgetPassScreen';
import SavedLogin from '../screens/SavedLogin';
import ChangeLanguage from '../screens/ChangeLanguage';
import { headerlessContentStyle, stackScreenOptions } from './screenOptions';
import type { AuthStackParamList } from './types';

const Stack = createNativeStackNavigator<AuthStackParamList>();

/** Shown while signed out. */
export default function AuthStack() {
  const { t } = useTranslation();
  return (
    <Stack.Navigator
      screenOptions={{
        ...stackScreenOptions(),
        headerShown: false,
        contentStyle: headerlessContentStyle(),
      }}
    >
      <Stack.Screen name="loginphone" component={LoginPhoneScreen} />
      <Stack.Screen name="loginemail" component={LoginEmailScreen} />
      <Stack.Screen name="forget" component={ForgetPassScreen} />
      <Stack.Screen name="saveLogin" component={SavedLogin} />
      <Stack.Screen
        name="changeLanguage"
        component={ChangeLanguage}
        options={{
          headerShown: true,
          headerTitle: t('Language'),
          contentStyle: stackScreenOptions().contentStyle,
        }}
      />
    </Stack.Navigator>
  );
}
