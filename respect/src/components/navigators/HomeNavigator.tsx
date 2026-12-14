import {Alert, StyleSheet, Text, View} from 'react-native';
import React from 'react';
import {createNativeStackNavigator} from '@react-navigation/native-stack';
import CreateTicket from '../CreateTicket';
import Homescreen from '../../screens/Homescreen';
import ViewNoticeScreen from '../../screens/ViewNoticeScreen';
import messaging from '@react-native-firebase/messaging';
import {useNavigation} from '@react-navigation/native';
import ViewTipScreen from '../../screens/ViewTipScreen';
import ViewTicketScreen from '../../screens/ViewTicketScreen';
import HappySurvey from '../../screens/HappySurvey';
import ViewSurvey from '../../screens/ViewSurvey';
import ViewTrainingScreen from '../../screens/ViewTrainingScreen';
import Survey from '../../screens/Survey';
import {useTranslation} from 'react-i18next';
import Training from '../../screens/Training';
import ChangeLanguage from '../../screens/ChangeLanguage';
import ChangeLanguageHome from '../../screens/ChangeLanguageHome';
import SubmittedSurvey from '../../screens/SubmittedSurvey';
import ViewHappySurvey from '../../screens/ViewHappySurvey';
import SubmittedSurveyHappy from '../../screens/SubmittedSurveyHappy';

const stack = createNativeStackNavigator();

const HomeNavigator = () => {
  const {t} = useTranslation();
  return (
    <stack.Navigator>
      <stack.Screen
        name="home"
        component={Homescreen}
        options={{
          headerTitleAlign: 'center',
          headerShown: false,
        }}
      />
      <stack.Screen
        name='submitedSurveyHappy'
        options={{
            headerShown: true,
            headerTitle: t('SatisfactionSurvey'),
            headerTitleAlign: 'center',
        }}
        component={SubmittedSurveyHappy}
        />
      <stack.Screen
        name="submitedSurvey"
        options={{
          headerShown: true,
          headerTitle: t('QuizLearn'),
          headerTitleAlign: 'center',
        }}
        component={SubmittedSurvey}
      />
      <stack.Screen
        name="viewHappySurvey"
        options={{
          headerShown: true,
          headerTitle: t('SatisfactionSurvey'),
          headerTitleAlign: 'center',
        }}
        component={ViewHappySurvey}
      />
      <stack.Screen
        options={{
          headerShown: true,
          headerTitleAlign: 'center',
          headerTitle: t('Notice'),
        }}
        name="ViewNoticeScreen"
        component={ViewNoticeScreen}
      />
      <stack.Screen
        options={{
          headerShown: true,
          headerTitleAlign: 'center',
          headerTitle: t('Tips'),
        }}
        name="ViewTipScreen"
        component={ViewTipScreen}
      />
      <stack.Screen
        name="ViewTicketScreen"
        component={ViewTicketScreen}
        options={{
          headerTitleAlign: 'center',
          headerTitle: t('Grievances'),
        }}
      />
      <stack.Screen
        name="happySurvey"
        options={{
          headerShown: true,
          headerTitle: t('SatisfactionSurvey'),
          headerTitleAlign: 'center',
        }}
        component={HappySurvey}
      />
      <stack.Screen
        name="viewSurvey"
        options={{
          headerShown: true,
          headerTitle: t('QuizLearn'),
          headerTitleAlign: 'center',
        }}
        component={ViewSurvey}
      />
      <stack.Screen
        options={{
          headerShown: true,
          headerTitleAlign: 'center',
          headerTitle: t('Training'),
        }}
        name="ViewTrainingScreen"
        component={ViewTrainingScreen}
      />
      <stack.Screen
        name="survey"
        options={{
          headerShown: true,
          headerTitle: t('QuizLearn'),
          headerTitleAlign: 'center',
        }}
        component={Survey}
      />
      <stack.Screen
        name="trainings"
        options={{
          headerShown: true,
          headerTitle: t('Training'),
          headerTitleAlign: 'center',
        }}
        component={Training}
      />
      <stack.Screen
        options={{
          headerShown: true,
          headerTitleAlign: 'center',
          headerTitle: t('Language'),
        }}
        name="changeLanguageHome"
        component={ChangeLanguageHome}
      />
    </stack.Navigator>
  );
};

export default HomeNavigator;

const styles = StyleSheet.create({});
