import {  View } from 'react-native'
import React, { useContext, useEffect, useState } from 'react'
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs'
import Icon from 'react-native-vector-icons/FontAwesome';
import MIcon from 'react-native-vector-icons/MaterialIcons';
import AIcon from 'react-native-vector-icons/AntDesign';
import EIcon from 'react-native-vector-icons/Entypo';
import MCIcon from 'react-native-vector-icons/MaterialCommunityIcons';
import PlusButton from '../PlusButton';
import TipsNavigator from './TipsNavigator';
import NoticeNavigator from './NoticeNavigator';
import MyProfileNavigator from './MyProfileNavigator';
import TicketNavigator from './TicketNavigator';
import messaging from '@react-native-firebase/messaging';
import AsyncStorage from '@react-native-async-storage/async-storage';
import HomeNavigator from './HomeNavigator';
import { useTranslation } from 'react-i18next';
import ChangeProfileContext from '../../context/ChangeProfileContext';

const tab = createBottomTabNavigator();

const TabNavigator = () => {
  const {t} = useTranslation();
  const a = useContext(ChangeProfileContext);

  const [home, setHome] = useState(0);
  const [notice, setNotice] = useState(10);
  const [tips, settips] = useState(0);
  const [ticket, setTicket] = useState(0);
  const [more, setMore] = useState(0);

  useEffect(()=>{
      a.updateCounter();
  }, [a.reRender])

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
    console.log('tabNav');
    a.updateCounter();
    
  });
  messaging().getInitialNotification().then(remoteMessage => {
    if (remoteMessage) {
      a.updateCounter();
      
    }
  });

  return (
    <tab.Navigator>
       <tab.Screen name="home" component={HomeNavigator}
          options={{
            tabBarIcon: ({focused, color, size})=>(
              <View style={{ position: 'relative', alignItems: 'center' }}>
                <MIcon
                  name='home'
                  size={size}
                  color={focused ? 'blue' : 'grey'}
                />
              </View>
            ),
            tabBarLabel: t('home'),
            headerShown: false,
            tabBarBadge: (home == 0)?undefined:home,
          }}
          />
        <tab.Screen  name="Notice" component={NoticeNavigator}
          options={{
            tabBarIcon: ({focused, color, size})=>(
              <View style={{ position: 'relative', alignItems: 'center' }}>
                <AIcon
                  name='notification'
                  size={size}
                  color={focused ? 'blue' : 'grey'}
                  />
              </View>
            ),
            headerShown: false,
            tabBarBadge: (a.noticeCount == 0)?undefined:a.noticeCount,
            tabBarLabel: t('Notice'),
          }}
        /> 
        <tab.Screen name="Tips" component={TipsNavigator}
          options={{
            tabBarIcon: ({focused, color, size})=>(
              <View style={{ position: 'relative', alignItems: 'center' }}>
                <MCIcon
                  name='lightbulb-on'
                  size={size}
                  color={focused ? 'blue' : 'grey'}
                />
              </View>
            ),
            headerShown: false,
            tabBarBadge: (a.tipsCount == 0)?undefined:a.tipsCount,
            tabBarLabel: t('Tips'),
          }}
        /> 
        <tab.Screen name="Grievances" component={TicketNavigator}
          options={{
            tabBarIcon: ({focused, color, size})=>(
              <View style={{ position: 'relative', alignItems: 'center' }}>
                <Icon
                  name='ticket'
                  size={size}
                  color={focused ? 'blue' : 'grey'}
                />
              </View>
            ),
            headerTitleAlign: 'center',
            headerRight: () => (
              <PlusButton />
            ),
            headerShown: false,
            tabBarBadge: (a.ticketCount == 0)?undefined:a.ticketCount,
            tabBarLabel: t('Grievances'),
          }}
        /> 
        <tab.Screen name="More" component={MyProfileNavigator}
          options={{
            tabBarIcon: ({focused, color, size})=>(
              <View style={{ position: 'relative', alignItems: 'center' }}>
                <EIcon
                  name='menu'
                  size={size}
                  color={focused ? 'blue' : 'grey'}
                />
              </View>
            ),
            headerShown: false,
            tabBarBadge: (a.moreCount == 0)?undefined:a.moreCount,
            tabBarLabel: t('More'),
          }}
        /> 
    </tab.Navigator>
  )
}

export default TabNavigator
