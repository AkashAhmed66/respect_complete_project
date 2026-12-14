import { Image, ImageBackground, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native'
import React, { useContext, useEffect, useState } from 'react'
import AsyncStorage from '@react-native-async-storage/async-storage'
import messaging from '@react-native-firebase/messaging';
import { useNavigation } from '@react-navigation/native'
import { useTranslation } from 'react-i18next';
import Header_v2 from '../components/Header_v2'
import Services from '../components/Services'
import ChangeProfileContext from '../context/ChangeProfileContext';

const Homescreen = () => {
  const [user, setUser] = useState('');
  const navigation = useNavigation();
  const [home, setHome] = useState(0);
  const [notice, setNotice] = useState(10);
  const [tips, settips] = useState(0);
  const [ticket, setTicket] = useState(0);
  const [more, setMore] = useState(0);
  const [train, setTrain] = useState(0);
  const [survey, setSurvey] = useState(0);
  const [happy, setHappy] = useState(0);
  const {t} = useTranslation();
  const a = useContext(ChangeProfileContext);

  useEffect(()=>{
    a.updateCounter();
  }, [])

  messaging().onMessage(async remoteMessage => {
    a.updateCounter();
    
  });
  messaging().onNotificationOpenedApp(remoteMessage => {
      if (remoteMessage) {
        a.updateCounter();
        
        var data = JSON.parse(remoteMessage.data.item);
        navigation.navigate(remoteMessage.data.screen, data);
      }
    }
  );
  messaging().getInitialNotification().then(remoteMessage => {
    if (remoteMessage) {
      
      // Alert.alert('reached here');
      var data = JSON.parse(remoteMessage.data.item);
      navigation.navigate(remoteMessage.data.screen, data);
    }
  });
  messaging().setBackgroundMessageHandler(async remoteMessage => {
    if (remoteMessage) {
      a.updateCounter()
      

      var data = JSON.parse(remoteMessage.data.item);
      navigation.navigate(remoteMessage.data.screen, data);
    }
  });

  useEffect(() => {
    const loadStoredValue = async () => {
      try {
        const value = await AsyncStorage.getItem('user');
        if (value !== null) {
          const tmp = JSON.parse(value)
          a.update(tmp);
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
      <Pressable onPress={()=>{navigation.navigate('changeLanguageHome')}} style={styles.language}>
        <Image style={styles.translate} source={require('../assets/images/translate.jpg')} />       
      </Pressable>
      <ScrollView>
        <Header_v2 user={a.user}/>
        <Services />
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
  },
  language:{
    display: 'flex',
    flexDirection: 'row',
    justifyContent: 'flex-end',
    padding: 15,
  },
  translate:{
    height: 35,
    width: 35
  }
})