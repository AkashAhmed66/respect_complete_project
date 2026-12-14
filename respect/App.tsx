import React, { useEffect } from 'react'
import { NavigationContainer, useNavigation } from '@react-navigation/native'
import { createNativeStackNavigator } from '@react-navigation/native-stack'
import TabNavigator from './src/components/navigators/TabNavigator';
import LoginEmailScreen from './src/screens/LoginEmailScreen';
import LoginPhoneScreen from './src/screens/LoginPhoneScreen';
import ForgetPassScreen from './src/screens/ForgetPassScreen';
import FirebaseHelpers from './src/helpers/FirebaseHelpers';
import './src/helpers/i18n'; 
import { useTranslation } from 'react-i18next';
import AsyncStorage from '@react-native-async-storage/async-storage'
import i18n from './src/helpers/i18n';
import ChangeLanguageLogin from './src/screens/ChangeLanguageLogin';
import SavedLogin from './src/screens/SavedLogin';
import ChangeProfileState from './src/context/ChangeProfileState';
import messaging from '@react-native-firebase/messaging';

const stack = createNativeStackNavigator();
const App = () => {
  const {t} = useTranslation();
  useEffect(() => {
    const fetch = async () => {
      FirebaseHelpers.requestUserPermission();
      FirebaseHelpers.listener()
      FirebaseHelpers.getToken();
      const lang = await AsyncStorage.getItem('language');
      if(lang == null){
        i18n.changeLanguage('en')
      }else{
        i18n.changeLanguage(lang)
      }
    }
    fetch();
  }, []);
  
  return (
    <ChangeProfileState>
      <NavigationContainer>
        <stack.Navigator>
          <stack.Screen
          options={{headerShown: false}}
          name='loginphone'
          component={LoginPhoneScreen}
          />
          <stack.Screen
          options={{headerShown: false}}
          name='forget'
          component={ForgetPassScreen}
          />
          <stack.Screen
          options={{headerShown: false}}
          name='loginemail'
          component={LoginEmailScreen}
          />
          <stack.Screen
          options={{headerShown: false}}
          name='saveLogin'
          component={SavedLogin}
          />
          <stack.Screen
          options={{headerShown: false}}
          name='home'
          component={TabNavigator}
          />
          <stack.Screen
          options={{
            headerShown: true,
            headerTitleAlign: 'center',
            headerTitle: t('Language')
          }}
          name='changeLanguage'
          component={ChangeLanguageLogin}
          />
        </stack.Navigator>
      </NavigationContainer>
    </ChangeProfileState>
  )
}

export default App
