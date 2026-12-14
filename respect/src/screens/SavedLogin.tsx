import { ActivityIndicator, Button, Image, ImageBackground, Pressable, SafeAreaView, ScrollView, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native'
import React, { useEffect, useState } from 'react'
import LinearGradient from 'react-native-linear-gradient'
import { CommonActions, StackActions, useNavigation } from '@react-navigation/native'
import axios from 'axios'
import AsyncStorage from '@react-native-async-storage/async-storage'
import messaging from '@react-native-firebase/messaging';
import i18n from '../helpers/i18n'
import { useTranslation } from 'react-i18next'

const SavedLogin = () => {
  const navigation = useNavigation();
  const {t} = useTranslation();
  const [loading, setLoading] = useState(false);
  const [rem, setRem] = useState([]);
  const urlPref = 'https://infinitycsr.nbm-intl.com/public/images/';

  useEffect(()=>{
    const fetch = async () => {
        var rvalue = await AsyncStorage.getItem('remember');
        let remembered = rvalue != null ? JSON.parse(rvalue) : [];
        setRem(remembered)
    }
    fetch();
  }, []);
  const handleRemoveUser = async (id: number) => {
    try {
      // Retrieve the 'remember' key from AsyncStorage
      const rvalue = await AsyncStorage.getItem('remember');
      const remembered = rvalue != null ? JSON.parse(rvalue) : [];
  
      // Filter out the item with the matching id
      const updatedRemembered = remembered.filter((item: { id: number }) => item.id !== id);
  
      // Save the updated array back to AsyncStorage
      await AsyncStorage.setItem('remember', JSON.stringify(updatedRemembered));
  
      // Update the state if needed
      setRem(updatedRemembered);
  
      // console.log(`User with id ${id} removed successfully.`);
    } catch (error) {
      console.error('Error removing user:', error);
    }
  };
  const handleLogin = async (phone:string, password:string) => {
    if(phone == '' || password == ''){
      console.warn('Please enter email and password!!!');
    }else{
      try {
        setLoading(true);
        const url = 'https://infinitycsr.nbm-intl.com/public/api/login';
        
        await messaging().registerDeviceForRemoteMessages();
        const token = await messaging().getToken();

        const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        var postData = null;

        if(emailPattern.test(phone.trim())){
          postData = {
            email: phone.trim(),
            password: password.trim(),
            fcmToken: token
          };
        }else{
          postData = {
              phone: phone.trim(),
              password: password.trim(),
              fcmToken: token
          };
        }
        const response = await axios.post(url, postData);
        const User = response.data;
        const jsonValue = JSON.stringify(response.data);
        await AsyncStorage.setItem('user', jsonValue);

        await AsyncStorage.setItem('notice', JSON.stringify(0));
        await AsyncStorage.setItem('tips', JSON.stringify(0));
        await AsyncStorage.setItem('ticket', JSON.stringify(0));
        await AsyncStorage.setItem('more', JSON.stringify(0));
        await AsyncStorage.setItem('happy', JSON.stringify(0));
        await AsyncStorage.setItem('quiz', JSON.stringify(0));
        await AsyncStorage.setItem('train', JSON.stringify(0));

        const lang = await AsyncStorage.getItem('language');
        if(lang == null){
          i18n.changeLanguage('en')
        }else{
          i18n.changeLanguage(lang)
        }
        navigation.dispatch(
          CommonActions.reset({
            index: 1,
            routes: [
              { name: 'home' },
            ],
          })
        );
        setLoading(false);
      } catch (error) {
          setLoading(false);
      }
    }
  }
  if(loading){
    return(
      <SafeAreaView style={styles.loading}>
        <ActivityIndicator size="large" color="black"/>
      </SafeAreaView>
    )
  }
  return (
    <><ImageBackground 
          source={require('../assets/images/background-image.jpg')} // Replace with your image path
          style={styles.background}
          >
      <ScrollView style={styles.body} keyboardShouldPersistTaps="handled">
          <View style={styles.logocontainer}>
            <Image style={styles.logo} source={require('../assets/images/logo.jpg')} />
            <Text style={styles.welcome}>{t('Welcome')}</Text>
            <Text style={styles.text}>Respect</Text>
          </View>
          <View style={styles.bodycontainer}>
          {rem.map((item, index) => (
            <Pressable 
              key={index} 
              style={styles.userContainer}
              onPress={() => handleLogin(item.phone, item.password)}
            >
              <Image source={{ uri: urlPref + item.image }} style={styles.userImage} />
              <View style={styles.userInfo}>
                <Text style={styles.userName}>{item.name}</Text>
              </View>
            
              {/* Cross Button */}
              <Pressable 
                style={styles.crossButton} 
                onPress={() => handleRemoveUser(item.id)} // Define handleRemoveUser for removal
              >
                <Text style={styles.crossText}>✕</Text>
              </Pressable>
            </Pressable>
          ))}
          </View>
          <Pressable style={styles.anotherContainer} onPress={
            ()=>{
              const restrain = 1;
              navigation.dispatch(
                StackActions.replace('loginphone', { 
                  params: restrain 
                })
              );
            }
          }>
            <Text style={styles.another}>Log in using another account</Text>
          </Pressable>

      </ScrollView>
    </ImageBackground></>
  )
}

export default SavedLogin

const styles = StyleSheet.create({
  body:{
    height: '100%',
    width: '100%',
  },
  logo:{
    height: 150,
    width: 150,
    borderRadius: 70,
  },
  text:{
    fontSize: 40,
    color: 'black',
  },
  logocontainer:{
    width: '100%',
    height: 300,
    alignItems: 'center',
    paddingTop: 80,
  },
  userContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#edece8',
    padding: 10,
    marginVertical: 5,
    marginHorizontal: 8,
    borderRadius: 15,
    elevation: 3,  
  },
  userImage: {
    width: 50,
    height: 50,
    borderRadius: 25,
    marginRight: 10,
  },
  userInfo: {
    flex: 1,
  },
  userName: {
    fontSize: 16,
    color: 'black',
  },
  bodycontainer: {
    marginTop: 20,
  },
  welcome:{
    fontSize: 20,
    color: 'black',
  },
  anotherContainer: {
    backgroundColor: '#0d6efd', // Primary button color
    paddingVertical: 12,
    paddingHorizontal: 24,
    borderRadius: 8,
    alignItems: 'center',   // Center text horizontally
    elevation: 3,           // Adds shadow on Android
    marginHorizontal: 8,
    marginTop: 5
  },
  another: {
    color: '#ffffff',       // Text color
    fontSize: 16,
    fontWeight: 'bold',
  },
  crossButton: {
    width: 30,
    height: 30,
    justifyContent: 'center',
    alignItems: 'center',
    borderRadius: 15,
    backgroundColor: '#f00',
  },
  crossText: {
    color: '#fff',
    fontSize: 18,
    fontWeight: 'bold',
  }  
})