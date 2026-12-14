import { Alert, ImageBackground, ScrollView, StyleSheet, Text, View } from 'react-native'
import React, { useEffect, useState } from 'react'
import Header from '../components/Header'
import Welcome from '../components/Welcome'
import AsyncStorage from '@react-native-async-storage/async-storage'
import Notice from './Notice'
import messaging from '@react-native-firebase/messaging';
import { useNavigation } from '@react-navigation/native'
import i18n from '../helpers/i18n'; 
import { useTranslation } from 'react-i18next';
import Recents from '../components/Recents'

const Homescreen = () => {
  const [user, setUser] = useState('');
  const navigation = useNavigation();
  const {t} = useTranslation();
  messaging().onNotificationOpenedApp(remoteMessage => {
    if (remoteMessage) {
      // Alert.alert('reached here')
      var data = JSON.parse(remoteMessage.data.item);
      navigation.navigate(remoteMessage.data.screen, data);
    }
  });
  messaging().getInitialNotification().then(remoteMessage => {
    if (remoteMessage) {
      // Alert.alert('reached here');
      var data = JSON.parse(remoteMessage.data.item);
      navigation.navigate(remoteMessage.data.screen, data);
    }
  }
);
  useEffect(() => {
    const loadStoredValue = async () => {
      try {
        const value = await AsyncStorage.getItem('user');
        if (value !== null) {
          const tmp = JSON.parse(value)
          await setUser(tmp);
        }
      } catch (e) {
        console.error('Failed to load the data from storage');
      }
    };
    loadStoredValue();
  }, []);

  return (
    <ImageBackground 
        source={require('../assets/images/background-image.jpg')} // Replace with your image path
        style={styles.background}
        >
    <View>
      <ScrollView>
        <Header user={user}/>
        <Welcome />
        <Text style = {styles.text}>{t("recent")}</Text>
        <Recents />
        {/* <Tips idCategory = {1}/> */}
      </ScrollView>
    </View>
    </ImageBackground>
  )
}

export default Homescreen

const styles = StyleSheet.create({
  text:{
    fontWeight: "bold",
    fontSize: 16,
    marginTop: 5,
    marginBottom: 7,
    marginLeft: 8,
    color: 'grey',
  },
  background: {
    height: '100%',
    width: '100%',
    resizeMode: 'cover',
  }
})