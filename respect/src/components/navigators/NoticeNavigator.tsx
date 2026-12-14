import { StyleSheet, Text, View } from 'react-native'
import React, { useContext, useEffect } from 'react'
import { createNativeStackNavigator } from '@react-navigation/native-stack'
import Notice from '../../screens/Notice';
import ViewNoticeScreen from '../../screens/ViewNoticeScreen';
import { useNavigation } from '@react-navigation/native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import messaging from '@react-native-firebase/messaging';
import { useTranslation } from 'react-i18next';
import ChangeProfileContext from '../../context/ChangeProfileContext';

const stack = createNativeStackNavigator();
const NoticeNavigator = () => {
  const navigation = useNavigation();
  const {t} = useTranslation();
  const a = useContext(ChangeProfileContext)

  useEffect(() => {
    const unsubscribe = navigation.addListener('focus', async () => {
      navigation.setOptions({ tabBarBadge: null });
      await AsyncStorage.setItem('notice', JSON.stringify(0));
      a.flushCounter('notice_count')
    });
    return unsubscribe;
  }, [navigation]);

  messaging().onMessage(async remoteMessage => {
      a.updateCounter();
      
  });
  messaging().onNotificationOpenedApp(remoteMessage => {
      if (remoteMessage) {
          a.updateCounter();
          
      }
  }
  );
  messaging().setBackgroundMessageHandler(async remoteMessage => {
    console.log('noticenav');
      a.updateCounter();
      
  });
  messaging().getInitialNotification().then(remoteMessage => {
      if (remoteMessage) {
          a.updateCounter();
          
      }
  });
  return (
    <stack.Navigator
    >
        <stack.Screen
        options={{
            headerShown: true,
            headerTitleAlign: 'center',
            headerTitle: t('Notice'), 
        }}
        name='Notice'
        component={Notice}
        />
        <stack.Screen
        options={{
            headerShown: true,
            headerTitleAlign: 'center',
            headerTitle: t('Notice'), 
        }}
        name='ViewNoticeScreen'
        component={ViewNoticeScreen}
        />
    </stack.Navigator>
  )
}

export default NoticeNavigator

const styles = StyleSheet.create({})