import { StyleSheet, Text, View } from 'react-native'
import React, { useContext, useEffect } from 'react'
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import CreateTicket from '../CreateTicket';
import ChooseTopic from '../ChooseTopic';
import ViewTicketScreen from '../../screens/ViewTicketScreen';
import Tickets from '../../screens/Tickets';
import PlusButton from '../PlusButton';
import TicketSubmitSuccess from '../../screens/TicketSubmitSuccess';
import { useNavigation } from '@react-navigation/native';
import messaging from '@react-native-firebase/messaging';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useTranslation } from 'react-i18next';
import ChangeProfileContext from '../../context/ChangeProfileContext';

const stack = createNativeStackNavigator();

const TicketNavigator = () => {
  const navigation = useNavigation();
  const {t} = useTranslation();
  const a = useContext(ChangeProfileContext)

  useEffect(() => {
    const unsubscribe = navigation.addListener('focus', async () => {
      navigation.setOptions({ tabBarBadge: null });
      await AsyncStorage.setItem('ticket', JSON.stringify(0));
      a.flushCounter('ticket_count')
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
    console.log('TicketNAv');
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
                name='ticket'
                component={Tickets}
                options={{
                    headerTitleAlign: 'center',
                    headerTitle: t('Grievances'),
                    headerRight: () => (
                        <PlusButton />
                    ),
                }}
            />
            <stack.Screen
                name='createTicket'
                component={CreateTicket}
                options={{
                    headerTitleAlign: 'center',
                    headerTitle: t('Grievances'),
                }}
            />
            <stack.Screen
                name='chooseTopic'
                component={ChooseTopic}
                options={{
                    headerTitleAlign: 'center',
                    headerTitle: t('GrievancesCategory'),
                }}
            />
            <stack.Screen
                name='ViewTicketScreen'
                component={ViewTicketScreen}
                options={{
                    headerTitleAlign: 'center',
                    headerTitle: t('Grievances'),
                }}
            /> 
            <stack.Screen
                name='ticketSubmitSuccess'
                component={TicketSubmitSuccess}
                options={{
                    headerTitleAlign: 'center',
                    headerTitle: t('Grievances'),
                }}
            /> 
        </stack.Navigator>
        
      )
}

export default TicketNavigator

const styles = StyleSheet.create({})