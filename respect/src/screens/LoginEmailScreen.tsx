import { ActivityIndicator, Button, Image, KeyboardAvoidingView, Pressable, SafeAreaView, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native'
import React, { useEffect, useState } from 'react'
import LinearGradient from 'react-native-linear-gradient'
import { CommonActions, StackActions, useNavigation } from '@react-navigation/native'
import axios from 'axios'
import AsyncStorage from '@react-native-async-storage/async-storage'
import messaging from '@react-native-firebase/messaging';

const LoginEmailScreen = () => {
  const navigation = useNavigation();
  
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [wrong, setWrong] = useState(false);
  const [loading, setLoading] = useState(true);
  useEffect(() => {
    const checkData = async () => {
      try {
        const value = await AsyncStorage.getItem('user');
        if (value != null) {
          navigation.dispatch(
            StackActions.replace('home')
          );
        }else{
          setLoading(false);
        }
      } catch (e) {
        setLoading(false);
        console.error('Failed to load the data from storage', e);
      }
    };
    
    checkData();
  }, []);
  
  const handleLogin = async () => {
    if(email == '' || password == ''){
      console.warn('Please enter email and password!!!');
    }else{
      try {
        setLoading(true);
        const url = 'https://infinitycsr.nbm-intl.com/public/api/login';
        
        await messaging().registerDeviceForRemoteMessages();
        const token = await messaging().getToken();
        
        const postData = {
          email: email.trim(),
          password: password.trim(),
          fcmToken: token
        };
        
        const response = await axios.post(url, postData);
        const jsonValue = JSON.stringify(response.data);
        await AsyncStorage.setItem('user', jsonValue);

        await AsyncStorage.setItem('notice', JSON.stringify(0));
        await AsyncStorage.setItem('tips', JSON.stringify(0));
        await AsyncStorage.setItem('ticket', JSON.stringify(0));
        await AsyncStorage.setItem('more', JSON.stringify(0));
        await AsyncStorage.setItem('happy', JSON.stringify(0));
        await AsyncStorage.setItem('quiz', JSON.stringify(0));
        await AsyncStorage.setItem('train', JSON.stringify(0));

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
          setWrong(true);
          console.warn('Wrong Credentials');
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
    <><LinearGradient colors={['#4c669f', '#3b5998', '#192f6a']}>
      <ScrollView style={styles.body} keyboardShouldPersistTaps="handled">
          <View style={styles.logocontainer}>
            <Image style={styles.logo} source={require('../assets/images/logo.jpg')} />
            <Text style={styles.text}>Respect</Text>
          </View>
          <View style={styles.bodycontainer}>
            {(wrong == true) ? 
              <View>
                <Text style={styles.wrong}>Wrong Credentials</Text>
              </View>:null
            }
            <View>
              <TextInput
                placeholder="Email"
                placeholderTextColor='white'
                style={styles.titleInput} 
                onChangeText={setEmail}
              />
              <TextInput
                placeholder="Password"
                placeholderTextColor='white'
                style={styles.titleInput}
                onChangeText={setPassword}
              />
                
              <Button
                title="Login"
                onPress={handleLogin}
              />
              {/* <Pressable onPress={()=>navigation.navigate("forget")}><Text style={styles.forget}>Forget Password</Text></Pressable> */}
              <Pressable style={{marginTop: 20}} onPress={()=>navigation.navigate("loginphone")}><Text style={styles.email}>Login With Phone</Text></Pressable>
            </View>
          </View>
      </ScrollView>
    </LinearGradient></>
  )
}

export default LoginEmailScreen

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
    color: 'white',
  },
  logocontainer:{
    width: '100%',
    height: 300,
    alignItems: 'center',
    paddingTop: 80,
  },
  bodycontainer:{
    marginTop: 60,
    width: '100%',
    height: 250,
    // backgroundColor: 'green',
    alignItems: 'center',

  },
  titleInput:{
    height: 40,
    borderColor: 'white',
    borderBottomWidth: 1,
    marginBottom: 10,
    width: 350,
    color: 'white',
    
  },
  forget:{
    width: 350,
    textAlign: 'center',
    marginTop: 10,
    color: 'white',
  },
  email:{
    width: 350,
    textAlign: 'center',
    color: 'white',
  },
  wrong:{
    textAlign: 'center',
    color: 'red',
    padding: 10,
  },
  loading:{
    height: '100%',
    alignItems: 'center',
    justifyContent: 'center',
  },
})