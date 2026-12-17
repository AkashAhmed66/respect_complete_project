import React from 'react';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Onboarding from '../screens/Onboarding';
import ChangeLanguage from '../screens/ChangeLanguage';
import { headerlessContentStyle, stackScreenOptions } from './screenOptions';
import type { OnboardingStackParamList } from './types';

const Stack = createNativeStackNavigator<OnboardingStackParamList>();

/** Shown once after the first sign-in; `onDone` hands over to the main tabs. */
export default function OnboardingStack({ onDone }: { onDone: () => void }) {
  const { t } = useTranslation();
  return (
    <Stack.Navigator
      screenOptions={{
        ...stackScreenOptions,
        headerShown: false,
        contentStyle: headerlessContentStyle,
      }}
    >
      <Stack.Screen name="onboarding">
        {() => <Onboarding onDone={onDone} />}
      </Stack.Screen>
      <Stack.Screen
        name="changeLanguage"
        component={ChangeLanguage}
        options={{
          headerShown: true,
          headerTitle: t('Language'),
          contentStyle: stackScreenOptions.contentStyle,
        }}
      />
    </Stack.Navigator>
  );
}
