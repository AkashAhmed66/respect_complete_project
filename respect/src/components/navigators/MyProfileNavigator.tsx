import { StyleSheet, Text, View } from 'react-native'
import React, { useContext, useEffect, useState } from 'react'
import { StackActions, useNavigation } from '@react-navigation/native'
import { createNativeStackNavigator } from '@react-navigation/native-stack'
import MyProfile from '../../screens/MyProfile';
import SettingsScreen from '../../screens/SettingsScreen';
import Survey from '../../screens/Survey';
import ViewSurvey from '../../screens/ViewSurvey';
import SurveySubmitSuccess from '../../screens/SurveySubmitSuccess';
import SubmittedSurvey from '../../screens/SubmittedSurvey';
import SubmittedSurveyHappy from '../../screens/SubmittedSurveyHappy';
import Training from '../../screens/Training';
import ViewTrainingScreen from '../../screens/ViewTrainingScreen';
import HappySurvey from '../../screens/HappySurvey';
import ViewHappySurvey from '../../screens/ViewHappySurvey';
import HappySubmited from '../../screens/HappySubmited';
import ChangePassword from '../../screens/ChangePassword';
import ChangeProfile from '../../screens/ChangeProfile';
import messaging from '@react-native-firebase/messaging';
import AsyncStorage from '@react-native-async-storage/async-storage';
import ChangeLanguage from '../../screens/ChangeLanguage';
import HappinessCompleted from '../../screens/HappinessCompleted';
import HappinessSurvey from '../../screens/HappinessSurvey';
import HappinessReason from '../../screens/HappinessReason';
import { useTranslation } from 'react-i18next';
import ViewProfile from '../../screens/ViewProfile';
import ChangeProfileContext from '../../context/ChangeProfileContext';

const stack = createNativeStackNavigator();

const MyProfileNavigator = () => {
  const {t} = useTranslation();
  const a = useContext(ChangeProfileContext);

  const navigation = useNavigation();
  useEffect(() => {
    const unsubscribe = navigation.addListener('focus', async () => {
      navigation.setOptions({ tabBarBadge: null });
      await AsyncStorage.setItem('more', JSON.stringify(0));
      a.flushCounter('more_count')
    });
    return unsubscribe;
  }, [navigation]);

    messaging().onMessage(async remoteMessage => {
        a.updateCounter();
        
    });
    messaging().onNotificationOpenedApp(remoteMessage => {
        a.updateCounter();
        
    }
    );
    messaging().setBackgroundMessageHandler(async remoteMessage => {
        a.updateCounter();
        
        console.log('myprofilenav');
    });
    messaging().getInitialNotification().then(remoteMessage => {
        a.updateCounter();
        
    });

  return (
    <stack.Navigator>
        <stack.Screen
        name='myprofile'
        options={{
            headerShown: true,
            headerTitle: t('MyProfile'),
            headerTitleAlign: 'center',
        }}
        component={MyProfile}
        />
        <stack.Screen
        name='happinessReason'
        options={{
            headerShown: true,
            headerTitle: t('SatisfactionSurvey'),
            headerTitleAlign: 'center',
        }}
        component={HappinessReason}
        />
        <stack.Screen
        name='settings'
        options={{
            headerShown: true,
            headerTitle: t('Setting'),
            headerTitleAlign: 'center',
        }}
        component={SettingsScreen}
        />
        <stack.Screen
        name='survey'
        options={{
            headerShown: true,
            headerTitle: t('QuizLearn'),
            headerTitleAlign: 'center',
        }}
        component={Survey}
        />
        <stack.Screen
        name='happySurvey'
        options={{
            headerShown: true,
            headerTitle: t('SatisfactionSurvey'),
            headerTitleAlign: 'center',
        }}
        component={HappySurvey}
        />
        <stack.Screen
        name='viewSurvey'
        options={{
            headerShown: true,
            headerTitle: t('QuizLearn'),
            headerTitleAlign: 'center',
        }}
        component={ViewSurvey}
        />
        <stack.Screen
        name='viewHappySurvey'
        options={{
            headerShown: true,
            headerTitle: t('SatisfactionSurvey'),
            headerTitleAlign: 'center',
        }}
        component={ViewHappySurvey}
        />
        <stack.Screen
        name='happyComplete'
        options={{
            headerShown: true,
            headerTitle: t('SatisfactionSurvey'),
            headerTitleAlign: 'center',
        }}
        component={HappinessCompleted}
        />
        
        <stack.Screen
        name='SurveySubmit'
        options={{
            headerShown: true,
            headerTitle: t('QuizLearn'),
            headerTitleAlign: 'center',
        }}
        component={SurveySubmitSuccess}
        />
        <stack.Screen
        name='submitedSurvey'
        options={{
            headerShown: true,
            headerTitle: t('QuizLearn'),
            headerTitleAlign: 'center',
        }}
        component={SubmittedSurvey}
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
        name='trainings'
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
            headerTitle: t('Training'),
        }}
        name='ViewTrainingScreen'
        component={ViewTrainingScreen}
        />
        <stack.Screen
        options={{
            headerShown: true,
            headerTitleAlign: 'center',
            headerTitle: t('SatisfactionSurvey'),
        }}
        name='happySubmitted'
        component={HappySubmited}
        />
        <stack.Screen
        options={{
            headerShown: true,
            headerTitleAlign: 'center',
            headerTitle: t('ChangePass')
        }}
        name='changePassword'
        component={ChangePassword}
        />
        <stack.Screen
        options={{
            headerShown: true,
            headerTitleAlign: 'center',
            headerTitle: t('ChangeProfile')
        }}
        name='changeProfile'
        component={ChangeProfile}
        />
        <stack.Screen
        options={{
            headerShown: true,
            headerTitleAlign: 'center',
            headerTitle: t('Language')
        }}
        name='changeLanguage'
        component={ChangeLanguage}
        />
        <stack.Screen
        options={{
            headerShown: true,
            headerTitleAlign: 'center',
            headerTitle: t('MyProfile')
        }}
        name='profile'
        component={ViewProfile}
        />
    </stack.Navigator>
  )
}

export default MyProfileNavigator

const styles = StyleSheet.create({})