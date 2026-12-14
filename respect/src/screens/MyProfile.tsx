import {
  StyleSheet,
  Text,
  View,
  ImageBackground,
  Image,
  Pressable,
  ScrollView,
  NativeModules,
  Alert,
} from 'react-native';
import React, {useContext, useEffect, useState} from 'react';
import {BlurView} from '@react-native-community/blur';
import Icon from 'react-native-vector-icons/AntDesign';
import {useNavigation} from '@react-navigation/native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import RNRestart from 'react-native-restart';
import axios from 'axios';
import messaging from '@react-native-firebase/messaging';
import {useTranslation} from 'react-i18next';
import ChangeProfileContext from '../context/ChangeProfileContext';

const MyProfile = () => {
  const {t} = useTranslation();
  const [happy, setHappy] = useState(0);
  const [quiz, setQuiz] = useState(0);
  const [train, setTrain] = useState(0);
  const date = new Date();
  const navigation = useNavigation();
  const urlPref = 'https://infinitycsr.nbm-intl.com/public/images/';
  const [user, setUser] = useState('');
  const a = useContext(ChangeProfileContext);

  useEffect(() => {
    a.updateCounter();
  });

  messaging().onMessage(async remoteMessage => {
    a.updateCounter();
    
  });
  messaging().onNotificationOpenedApp(async remoteMessage => {
    a.updateCounter();
    
  });
  messaging().setBackgroundMessageHandler(async remoteMessage => {
    console.log('myprofile');
    a.updateCounter();
    
  });
  messaging()
    .getInitialNotification()
    .then(async remoteMessage => {
      a.updateCounter();
      
    });

  const handleLogout = async () => {
    try {
      const value = await AsyncStorage.getItem('user');
      const user = JSON.parse(value);

      const url = 'https://infinitycsr.nbm-intl.com/public/api/logout';

      const postData = {
        email: user.email,
      };

      const response = await axios.post(url, postData);

      await AsyncStorage.removeItem('user');
      RNRestart.Restart();
    } catch (e) {
      console.error('Failed to clear the data from storage', e);
    }
  };

  useEffect(() => {
    const fetchData = async () => {
      try {
        const value = await AsyncStorage.getItem('user');
        if (value !== null) {
          const tmp = JSON.parse(value);
          await setUser(tmp);
        }
      } catch (error) {
        console.warn('Error submitting post request:', error);
      }
    };
    fetchData();
  }, []);

  return (
    <ImageBackground
      source={require('../assets/images/background-image.jpg')} // Replace with your image path
      style={styles.background}>
      <ScrollView style={styles.main}>
        {a.user && (
          <ImageBackground source={{uri: urlPref + a.user.imageUrl}}>
            <BlurView style={styles.blur} blurType="light" blurAmount={10} />
            <View style={styles.head}>
              <View style={styles.imageConteiner}>
                <Image
                  style={styles.profilePicture}
                  source={{uri: urlPref + a.user.imageUrl}}
                />
                <Text style={styles.name}>{user.name}</Text>
                <Pressable
                  onPress={() => {
                    navigation.navigate('profile');
                  }}>
                  <Text style={styles.myProfile}>{t('MyProfile')}</Text>
                </Pressable>
              </View>
            </View>
          </ImageBackground>
        )}

        <View style={styles.body}>
          <Pressable
            style={styles.bodyMenu}
            onPress={async () => {
              navigation.navigate('survey');
              setQuiz(0);
              await AsyncStorage.setItem('quiz', JSON.stringify(0));
            }}>
            <View style={styles.bodyMenuLeft}>
              <Image
                source={require('../assets/images/quiz141.jpg')}
                style={styles.menuIcon}
              />
              <Text style={styles.bodyMenuText}>{t('QuizLearn')}</Text>
              {a.quizCount ? (
                <View style={styles.badgeContainer}>
                  <Text style={styles.badge}>{a.quizCount}</Text>
                </View>
              ) : null}
            </View>
            <View style={styles.bodyMenuRight}>
              <Icon style={styles.rightIcon} name="right" size={15} />
            </View>
          </Pressable>
          <Pressable
            style={styles.bodyMenu}
            onPress={async () => {
              navigation.navigate('happySurvey');
              setHappy(0);
              await AsyncStorage.setItem('happy', JSON.stringify(0));
            }}>
            <View style={styles.bodyMenuLeft}>
              <Image
                source={require('../assets/images/rate.jpg')}
                style={styles.menuIcon}
              />
              <Text style={styles.bodyMenuText}>{t('SatisfactionSurvey')}</Text>

              {a.surveyCount ? (
                <View style={styles.badgeContainer}>
                  <Text style={styles.badge}>{a.surveyCount}</Text>
                </View>
              ) : null}
            </View>
            <View style={styles.bodyMenuRight}>
              <Icon style={styles.rightIcon} name="right" size={15} />
            </View>
          </Pressable>
          <Pressable
            style={styles.bodyMenu}
            onPress={async () => {
              navigation.navigate('trainings');
              setTrain(0);
              await AsyncStorage.setItem('train', JSON.stringify(0));
            }}>
            <View style={styles.bodyMenuLeft}>
              <Image
                source={require('../assets/images/presentation.jpg')}
                style={styles.menuIcon}
              />
              <Text style={styles.bodyMenuText}>{t('Training')}</Text>

              {a.trainingCount ? (
                <View style={styles.badgeContainer}>
                  <Text style={styles.badge}>{a.trainingCount}</Text>
                </View>
              ) : null}
            </View>
            <View style={styles.bodyMenuRight}>
              <Icon style={styles.rightIcon} name="right" size={15} />
            </View>
          </Pressable>

          <Pressable
            style={styles.bodyMenu}
            onPress={() => navigation.navigate('settings')}>
            <View style={styles.bodyMenuLeft}>
              <Image
                source={require('../assets/images/settings.jpg')}
                style={styles.menuIcon}
              />
              <Text style={styles.bodyMenuText}>{t('Setting')}</Text>
            </View>
            <View style={styles.bodyMenuRight}>
              <Icon style={styles.rightIcon} name="right" size={15} />
            </View>
          </Pressable>

          <Pressable style={styles.bodyMenu} onPress={handleLogout}>
            <View style={styles.bodyMenuLeft}>
              <Image
                source={require('../assets/images/turn-off.jpg')}
                style={styles.menuIcon}
              />
              <Text style={styles.bodyMenuText}>{t('Logout')}</Text>
            </View>
            <View style={styles.bodyMenuRight}>
              <Icon style={styles.rightIcon} name="right" size={15} />
            </View>
          </Pressable>
        </View>
      </ScrollView>
    </ImageBackground>
  );
};

export default MyProfile;

const styles = StyleSheet.create({
  main: {
    height: '100%',
  },
  head: {
    height: 250,
    width: '100%',
  },
  body: {
    backgroundColor: 'transparent',
    height: 600,
    width: '100%',
    display: 'flex',
    alignItems: 'center',
  },
  blur: {
    position: 'absolute',
    top: 0,
    bottom: 0,
    left: 0,
    right: 0,
  },
  profilePicture: {
    height: 80,
    width: 80,
    borderRadius: 50,
  },
  myProfile: {
    backgroundColor: '#14CEE7',
    color: 'white',
    width: 85,
    height: 24,
    marginTop: 10,
    textAlign: 'center',
    justifyContent: 'center',
    borderRadius: 20,
  },
  imageConteiner: {
    height: '100%',
    width: '100%',
    justifyContent: 'center',
    alignItems: 'center',
  },
  name: {
    marginTop: 10,
    color: 'black',
    fontWeight: 'bold',
  },
  bodyMenu: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    padding: 10,
    backgroundColor: '#f9f9f9',
    borderRadius: 15,
    marginTop: 5,
    width: '95%',
    marginVertical: 5,
    elevation: 3,
    shadowColor: '#000',
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
  },
  bodyMenuLeft: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  bodyMenuText: {
    fontSize: 16,
    fontWeight: 'bold',
    color: '#000',
    marginLeft: 10,
  },
  badgeContainer: {
    marginLeft: 8, // space between text and badge
    backgroundColor: 'red',
    borderRadius: 12,
    paddingHorizontal: 6,
    paddingVertical: 2,
    alignItems: 'center',
    justifyContent: 'center',
  },
  badge: {
    color: '#fff',
    fontSize: 12,
    fontWeight: 'bold',
  },
  bodyMenuRight: {
    padding: 5,
    borderRadius: 50,
    borderWidth: 2,
    borderColor: 'black',
  },
  rightIcon: {
    color: '#000',
  },
  menuIcon: {
    height: 30,
    width: 30,
  },
});
