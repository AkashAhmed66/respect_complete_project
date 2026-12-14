import { ActivityIndicator, Button, Image, ImageBackground, Pressable, SafeAreaView, ScrollView, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native'
import React, { useEffect, useState } from 'react'
import { CommonActions, StackActions, useNavigation } from '@react-navigation/native'
import axios from 'axios'
import AsyncStorage from '@react-native-async-storage/async-storage'
import messaging from '@react-native-firebase/messaging';
import i18n from '../helpers/i18n'
import { useTranslation } from 'react-i18next'
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { RadioButton } from 'react-native-paper';
import MIcon from 'react-native-vector-icons/MaterialIcons';
import IIcon from 'react-native-vector-icons/Ionicons';
import AIcon from 'react-native-vector-icons/AntDesign';

const LoginPhoneScreen = ({route}) => {
  const navigation = useNavigation();
  const {t} = useTranslation();
  const [phone, setPhone] = useState('');
  const [password, setPassword] = useState('');
  const [wrong, setWrong] = useState(false);
  const [loading, setLoading] = useState(true);
  const [showPassword, setShowPassword] = useState(false);
  const [checked, setChecked] = useState(0);

  const togglePasswordVisibility = () => {
    setShowPassword(!showPassword);
  };
  useEffect(() => {
    const checkData = async () => {
      try {
        const lang = await AsyncStorage.getItem('language');
        if(lang == null){
          i18n.changeLanguage('en')
        }else{
          i18n.changeLanguage(lang)
        }
        const value = await AsyncStorage.getItem('user');
        if (value != null) {
          navigation.dispatch(
            StackActions.replace('home')
          );
          return;
        }
        var rvalue = await AsyncStorage.getItem('remember');
        let remembered = rvalue != null ? JSON.parse(rvalue) : [];

        if(remembered && remembered.length > 0 && route.params == null){
          setLoading(false);
          navigation.dispatch(
            StackActions.replace('saveLogin')
          );
        } 
        setLoading(false);
      } catch (e) {
        setLoading(false);
        console.error('Failed to load the data from storage', e);
      }
    };
    checkData();
  }, []);
  
  const handleLogin = async () => {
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
        if(checked){
          const newValue = {
            phone: phone,
            name: User.name,
            password: password,
            image: User.imageUrl,
            id: User.id,
          }
  
          var value = await AsyncStorage.getItem('remember');
          let remembered = value != null ? JSON.parse(value) : [];
          if(remembered == null) remembered = [];
          var cnt = 0;
          remembered.map((item)=>{
            if(item.id == User.id) {
              cnt = 1;
            }
          })
          if(cnt == 0) remembered.push(newValue);
          await AsyncStorage.setItem('remember', JSON.stringify(remembered));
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
          setWrong(true);
          setPassword('');
          setLoading(false);
      }
    }
  }
  const changeLan = async () => {
    const newLanguage = i18n.language === 'en' ? 'bn' : 'en';
    i18n.changeLanguage(newLanguage);
    await AsyncStorage.setItem('language', newLanguage);
  }
  if(loading){
    return(
      <SafeAreaView style={styles.loading}>
        <ActivityIndicator size="large" color="black"/>
      </SafeAreaView>
    )
  }
  return (
    <>
      <ImageBackground 
      source={require('../assets/images/background-image.jpg')} // Replace with your image path
      style={styles.background}
      >
      <Pressable onPress={()=>{navigation.navigate('changeLanguage')}} style={styles.language}>
        <Image style={styles.translate} source={require('../assets/images/translate.jpg')} />
        {/* <MIcon
            name='language'
            size={35}
            color='black'
          /> */}
      </Pressable>
      <ScrollView style={styles.body} keyboardShouldPersistTaps="handled">
        <View style={styles.logocontainer}>
          <Image style={styles.logo} source={require('../assets/images/logo.jpg')} />
          <Text style={styles.text}>RESPECT</Text>
          <Text style={styles.welcome}>Worker App</Text>
        </View>
        <View style={styles.bodycontainer}>
          {(wrong == true) ? 
            <View>
              <Text style={styles.wrong}>Wrong Credentials</Text>
            </View>:null
          }
          <View>
            <View style={styles.passwordContainer}>
              <AIcon
                    name='user'
                    size={35}
                    style={styles.leftImage}
                />
              <TextInput
                placeholder={t('Phone') + "/" + t('email')}
                placeholderTextColor='#9a9a9a'
                style={styles.titleInput}
                onChangeText={setPhone}
              />
            </View>
            <View style={styles.passwordContainer}>
              <IIcon
                  name='key-outline'
                  size={32}
                  style={styles.leftImage}
                />
              <TextInput
                placeholder={t('Password')}
                placeholderTextColor='#9a9a9a'
                style={styles.passwordInput}
                secureTextEntry={!showPassword}
                onChangeText={setPassword}
              />
              <TouchableOpacity onPress={togglePasswordVisibility} style={styles.eyeIcon}>
                <Icon
                  name={showPassword ? 'eye' : 'eye-off'}
                  size={20}
                  color="#9a9a9a"
                />
              </TouchableOpacity>
            </View>
            <View style={{ flexDirection: 'row', alignItems: 'center', position: 'relative', left: -6 }}>
              <RadioButton
                value="yes"
                status={checked == 1 ? 'checked' : 'unchecked'}
                onPress={() => setChecked(!checked)}
                color="#9a9a9a" 
                uncheckedColor="#9a9a9a" 
              />
              <Text style={{ fontSize: 16, color: "#9a9a9a" }}>{t('remember')}</Text>
            </View>
            <TouchableOpacity style={styles.button} onPress={handleLogin}>
              <Text style={styles.buttonText}>{t('Login')}</Text>
            </TouchableOpacity>
            {/* <TouchableOpacity style={styles.buttonBlue} onPress={changeLan}>
              <Text style={styles.buttonText}>{t('lan')}</Text>
            </TouchableOpacity> */}
          </View>
        </View>
      </ScrollView>
    </ImageBackground>
    </>
  )
}

export default LoginPhoneScreen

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
    fontSize: 35,
    color: 'black',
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
    height: 300,
    // backgroundColor: 'green',
    alignItems: 'center',
  },
  titleInput:{
    width: '89.5%',
    color: 'black',
    backgroundColor: 'white',
    borderRadius: 10,
  },
  forget:{
    width: 350,
    textAlign: 'center',
    marginTop: 20,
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
  welcome:{
    fontSize: 20,
    color: 'black',
  },
  button: {
    width: '70%', // Half of the screen width
    backgroundColor:'#187dff',
    padding: 10,
    paddingHorizontal: 60,
    borderRadius: 25,
    alignItems: 'center',
    justifyContent: 'center',
    alignSelf: 'center', // Center horizontally
    marginVertical: 20,
  },
  buttonBlue:{
    backgroundColor: '#0d6efd', 
    paddingVertical: 12, 
    paddingHorizontal: 24, 
    borderRadius: 8, 
    alignItems: 'center',
    justifyContent: 'center', 
    marginVertical: 10, 
  },
  buttonText: {
    color: '#FFF', 
    fontSize: 16, 
    fontWeight: 'bold',
  },
  passwordContainer: {
    width: '90%',
    flexDirection: 'row',
    alignItems: 'center',
    marginVertical: 10,
    backgroundColor: 'white',
    borderRadius: 10,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.25,
    shadowRadius: 3.84,
    elevation: 3, // Android shadow
  },
  passwordInput: {
    flex: 1,
    color: 'black',
  },
  eyeIcon: {
    padding: 10,
  },
  background: {
    flex: 1,
    justifyContent: 'center',
    position: 'relative',
  },
  language:{
    display: 'flex',
    flexDirection: 'row',
    justifyContent: 'flex-end',
    padding: 15,
  },
  leftImage: {
    height: 30,
    width: 30,
    color: "#9a9a9a",
    marginHorizontal: 5,
    shadowColor: '#000',
    shadowOpacity: 0.8,
    shadowRadius: 3.84,
  },
  translate:{
    height: 35,
    width: 35
  }
})