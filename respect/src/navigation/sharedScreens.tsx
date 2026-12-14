import React from 'react';
import type { createNativeStackNavigator } from '@react-navigation/native-stack';
import type { TFunction } from 'i18next';
import ViewNoticeScreen from '../screens/ViewNoticeScreen';
import ViewTipScreen from '../screens/ViewTipScreen';
import ViewTrainingScreen from '../screens/ViewTrainingScreen';
import Survey from '../screens/Survey';
import ViewSurvey from '../screens/ViewSurvey';
import SubmittedSurvey from '../screens/SubmittedSurvey';
import SurveySubmitSuccess from '../screens/SurveySubmitSuccess';
import HappySurvey from '../screens/HappySurvey';
import ViewHappySurvey from '../screens/ViewHappySurvey';
import SubmittedSurveyHappy from '../screens/SubmittedSurveyHappy';
import HappySubmited from '../screens/HappySubmited';
import Training from '../screens/Training';
import type { SharedContentParamList } from './types';

type SharedRoute = keyof SharedContentParamList;

interface SharedScreen {
  name: SharedRoute;
  // Screens have different param types; the typed param lists in ./types guard the call sites.
  component: React.ComponentType<any>;
  /** Translation key for the header title. */
  titleKey: string;
}

/** Content screens reachable from more than one tab (Home and More). */
const SHARED_SCREENS: readonly SharedScreen[] = [
  { name: 'ViewNoticeScreen', component: ViewNoticeScreen, titleKey: 'Notice' },
  { name: 'ViewTipScreen', component: ViewTipScreen, titleKey: 'Tips' },
  {
    name: 'ViewTrainingScreen',
    component: ViewTrainingScreen,
    titleKey: 'Training',
  },
  { name: 'trainings', component: Training, titleKey: 'Training' },
  { name: 'survey', component: Survey, titleKey: 'QuizLearn' },
  { name: 'viewSurvey', component: ViewSurvey, titleKey: 'QuizLearn' },
  { name: 'submitedSurvey', component: SubmittedSurvey, titleKey: 'QuizLearn' },
  {
    name: 'SurveySubmit',
    component: SurveySubmitSuccess,
    titleKey: 'QuizLearn',
  },
  {
    name: 'happySurvey',
    component: HappySurvey,
    titleKey: 'SatisfactionSurvey',
  },
  {
    name: 'viewHappySurvey',
    component: ViewHappySurvey,
    titleKey: 'SatisfactionSurvey',
  },
  {
    name: 'submitedSurveyHappy',
    component: SubmittedSurveyHappy,
    titleKey: 'SatisfactionSurvey',
  },
  {
    name: 'happySubmitted',
    component: HappySubmited,
    titleKey: 'SatisfactionSurvey',
  },
];

type StackFor<P extends SharedContentParamList> = ReturnType<
  typeof createNativeStackNavigator<P>
>;

/**
 * The shared screens as `<Stack.Screen>` elements, to be spread into a stack's children.
 * (A function rather than a component: navigators only accept `Screen` elements as children.)
 */
export function sharedContentScreens<P extends SharedContentParamList>(
  Stack: StackFor<P>,
  t: TFunction,
) {
  return SHARED_SCREENS.map(screen => (
    <Stack.Screen
      key={screen.name}
      name={screen.name as keyof P & string}
      component={screen.component}
      options={{ headerTitle: t(screen.titleKey) }}
    />
  ));
}
