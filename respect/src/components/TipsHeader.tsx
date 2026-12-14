import {Pressable, StyleSheet, Text, View, ViewComponent} from 'react-native';
import React, {useContext, useEffect, useState} from 'react';
import Icon from 'react-native-vector-icons/Ionicons';
import MIcon from 'react-native-vector-icons/MaterialIcons';
import Icon6 from 'react-native-vector-icons/FontAwesome6';
import FIcon6 from 'react-native-vector-icons/Fontisto';
import Anticon from 'react-native-vector-icons/AntDesign';
import messaging from '@react-native-firebase/messaging';
import ChangeLanguage from '../screens/ChangeLanguage';
import ChangeProfileContext from '../context/ChangeProfileContext';
const TipsHeader = (props: any) => {
  const [idx, setIdx] = useState(5);
  const a = useContext(ChangeProfileContext)
  useEffect(() => {
    messaging().onMessage(async remoteMessage => {
      setIdx(5);
      a.updateCounter();
      
    });
    messaging().onNotificationOpenedApp(remoteMessage => {
      if (remoteMessage) {
        setIdx(5);
        a.updateCounter();
        
      }
    });
    messaging().setBackgroundMessageHandler(async remoteMessage => {
      console.log('tipsheader');
      setIdx(5);
      a.updateCounter();
      
    });
    messaging()
      .getInitialNotification()
      .then(remoteMessage => {
        if (remoteMessage) {
          setIdx(5);
          a.updateCounter();
          
        }
      });
  }, []);
  return (
    <View style={styles.body}>
      <Pressable
        style={{height: 40, width: 40}}
        onPress={() => {
          setIdx(5);
          props.childData(5);
        }}>
        <Anticon
          style={{color: 'red', position: 'relative'}}
          name="bars"
          size={38}
        />
        {idx === 5 ? (
          <View
            style={{
              backgroundColor: 'red',
              width: '100%',
              height: 5,
              borderRadius: 5,
            }}></View>
        ) : null}
      </Pressable>
      <Pressable
        style={{height: 40, width: 40}}
        onPress={() => {
          setIdx(0);
          props.childData(0);
        }}>
        <FIcon6
          style={{color: '#FFC300', position: 'relative', left: 10}}
          name="dollar"
          size={38}
        />
        {idx === 0 ? (
          <View
            style={{
              backgroundColor: '#FFC300',
              width: '100%',
              height: 5,
              borderRadius: 5,
            }}></View>
        ) : null}
      </Pressable>
      <Pressable
        style={{height: 40, width: 40}}
        onPress={() => {
          setIdx(1);
          props.childData(1);
        }}>
        <Icon style={{color: '#B0E35A'}} name="heart" size={40} />
        {idx === 1 ? (
          <View
            style={{
              backgroundColor: '#B0E35A',
              width: '100%',
              height: 5,
              borderRadius: 5,
            }}></View>
        ) : null}
      </Pressable>
      <Pressable
        style={{height: 40, width: 40}}
        onPress={() => {
          setIdx(2);
          props.childData(2);
        }}>
        <MIcon style={{color: '#4EE3C0'}} name="health-and-safety" size={40} />
        {idx === 2 ? (
          <View
            style={{
              backgroundColor: '#4EE3C0',
              width: '100%',
              height: 5,
              borderRadius: 5,
            }}></View>
        ) : null}
      </Pressable>
      <Pressable
        style={{height: 40, width: 40}}
        onPress={() => {
          setIdx(3);
          props.childData(3);
        }}>
        <Icon6 style={{color: '#14CEE7'}} name="stairs" size={40} />
        {idx === 3 ? (
          <View
            style={{
              backgroundColor: '#14CEE7',
              width: '100%',
              height: 5,
              borderRadius: 5,
            }}></View>
        ) : null}
      </Pressable>
      <Pressable
        style={{height: 40, width: 40}}
        onPress={() => {
          setIdx(4);
          props.childData(4);
        }}>
        <FIcon6 style={{color: '#416699'}} name="move-h-a" size={40} />
        {idx === 4 ? (
          <View
            style={{
              backgroundColor: '#416699',
              width: '100%',
              height: 5,
              borderRadius: 5,
            }}></View>
        ) : null}
      </Pressable>
    </View>
  );
};

export default TipsHeader;

const styles = StyleSheet.create({
  body: {
    height: 50,
    width: '94%',
    marginHorizontal: 8,
    display: 'flex',
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginVertical: 10,
  },
  bottomline1: {},
});
