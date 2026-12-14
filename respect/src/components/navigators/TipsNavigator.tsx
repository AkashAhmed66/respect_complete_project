import { StyleSheet, Text, View } from 'react-native'
import React, { useContext, useEffect } from 'react'
import { createNativeStackNavigator } from '@react-navigation/native-stack'
import TipsScScreen from '../../screens/TipsScScreen';
import ViewTipScreen from '../../screens/ViewTipScreen';
import { useNavigation } from '@react-navigation/native';
import messaging from '@react-native-firebase/messaging';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useTranslation } from 'react-i18next';
import ChangeProfileContext from '../../context/ChangeProfileContext';


const stack = createNativeStackNavigator();

const TipsNavigator = () => {
  const navigation = useNavigation();
  const {t} = useTranslation();
  const a = useContext(ChangeProfileContext)
  useEffect(() => {
    const unsubscribe = navigation.addListener('focus', async () => {
      navigation.setOptions({ tabBarBadge: null });
      await AsyncStorage.setItem('tips', JSON.stringify(0));
      a.flushCounter('tips_count')
    });
    return unsubscribe;
  }, [navigation]);

  const counterIncrement = async (remoteMessage : any) => {
    a.updateCounter();
    
  }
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
    console.log('tipsnav');
    a.updateCounter();
    
  });
  messaging().getInitialNotification().then(remoteMessage => {
    if (remoteMessage) {
      a.updateCounter();
      
    }
  });
  return (
    <stack.Navigator>
        <stack.Screen
        options={{
            headerShown: true,
            headerTitleAlign: 'center',
            headerTitle: t('Tips'), 
        }}
        name='Tips'
        component={TipsScScreen}
        />
        <stack.Screen
            options={{
                headerShown: true,
                headerTitleAlign: 'center',
                headerTitle: t('Tips'), 
            }}
            name='ViewTipScreen'
            component={ViewTipScreen}
        />
    </stack.Navigator>
  )
}

export default TipsNavigator

const styles = StyleSheet.create({})