import {
  StyleSheet,
  Text,
  View,
  ScrollView,
  ImageBackground,
} from 'react-native';
import React, {useContext, useEffect, useState} from 'react';
import Tips from '../components/Tips';
import TipsHeader from '../components/TipsHeader';
import messaging from '@react-native-firebase/messaging';
import ChangeProfileContext from '../context/ChangeProfileContext';

const TipsScScreen = () => {
  const [categoryId, setCategoryId] = useState(6);
  const a = useContext(ChangeProfileContext);
  
  const categoryIdfunc = (id: any) => {
    setCategoryId(id + 1);
  };
  useEffect(() => {
    messaging().onMessage(async remoteMessage => {
      setCategoryId(6);
      a.updateCounter();
      
    });
    messaging().onNotificationOpenedApp(remoteMessage => {
      if (remoteMessage) {
        setCategoryId(6);
        a.updateCounter();
        
      }
    });
    messaging().setBackgroundMessageHandler(async remoteMessage => {
      console.log('tipsScreen');
      setCategoryId(6);
      a.updateCounter();
      
    });
    messaging()
      .getInitialNotification()
      .then(remoteMessage => {
        a.updateCounter();
        
        if (remoteMessage) {
          setCategoryId(6);
        }
      });
  }, []);
  return (
    <ImageBackground
      source={require('../assets/images/background-image.jpg')} // Replace with your image path
      style={styles.background}>
      <View>
        {/* <TipsHeader childData = {categoryIdfunc}/> */}
        <ScrollView>
          <Tips idCategory={categoryId} />
        </ScrollView>
      </View>
    </ImageBackground>
  );
};

export default TipsScScreen;

const styles = StyleSheet.create({
  background: {
    height: '100%',
    width: '100%',
    resizeMode: 'cover',
  },
});
