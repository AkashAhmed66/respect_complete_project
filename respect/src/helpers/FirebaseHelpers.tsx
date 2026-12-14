import React, { useEffect } from 'react';
import messaging from '@react-native-firebase/messaging';
import { Alert } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useNavigation } from '@react-navigation/native';

class FirebaseHelpers {
    static async listener(): any {
        // Handle the case when the app is opened from the background by a notification
        const navigation = useNavigation();
        const unsubscribeFromNotificationOpenedApp = messaging().onNotificationOpenedApp(remoteMessage => {
            if (remoteMessage) {
            Alert.alert("Notification caused app to open from background state");
            }
        });
    
        // Handle the case when the app is launched from a terminated state by a notification
        messaging().getInitialNotification()
            .then(remoteMessage => {
            if (remoteMessage) {
                Alert.alert("Notification caused app to open from quit state");
            }
            });
  
      // Clean up the listener
      return unsubscribeFromNotificationOpenedApp;
    }
    static async getToken(): string {
        await messaging().registerDeviceForRemoteMessages();
        const token = await messaging().getToken();
        return token;
    }
    
    static async requestUserPermission(): any {
        const authStatus = await messaging().requestPermission();
        const enabled =
        authStatus === messaging.AuthorizationStatus.AUTHORIZED ||
        authStatus === messaging.AuthorizationStatus.PROVISIONAL;
    
        if (enabled) {
            console.log('Authorization status:', authStatus);
        }
    }

}

export default FirebaseHelpers;
