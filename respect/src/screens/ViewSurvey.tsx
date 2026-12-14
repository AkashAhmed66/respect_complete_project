import {
  ActivityIndicator,
  Button,
  ImageBackground,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import React, {useEffect, useMemo, useState} from 'react';
import Questions from '../components/Questions';
import {
  CommonActions,
  StackActions,
  useNavigation,
} from '@react-navigation/native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import axios from 'axios';
import {SafeAreaView} from 'react-native-safe-area-context';
import NoQuestionFound from './NoQuestionFound';
import {t} from 'i18next';
import {useTranslation} from 'react-i18next';

const ViewSurvey = ({route}) => {
  const navigation = useNavigation();
  const [loading, setLoading] = useState(true);
  const [evalArray, setEvalArray] = useState([]);
  const [show, setShow] = useState(0);
  const [temp, setTemp] = useState(0);
  const [sitch, setSitch] = useState(0);
  const {t} = useTranslation();
  
  const fetchData = async () => {
    try {
      const value = await AsyncStorage.getItem('user');
      const userId = value ? JSON.parse(value).id : null;
      const surveyId = route.params.id;

      const response = await axios.get(
        'https://infinitycsr.nbm-intl.com/public/api/surveyResponse/userId/$' +
          userId +
          '/surveyId/$' +
          surveyId,
      );
      console.log('surevy response', response.data)
      if (response.data == 1) {
        navigation.dispatch(StackActions.replace('submitedSurvey'));
        // navigation.navigate('submitedSurvey');
      }

      setLoading(false);
    } catch (error) {
      console.warn('Error submitting post request:', error);
    }
  };

  useEffect(() => {
    fetchData();
  }, []);

  let array = [];
  if (route.params.questions){
    array = new Array(Object.keys(route.params.questions).length).fill(0);
    console.log('array', route.params.questions)
  }

  const evaluate = async () => {
    let ans = 0;
    route.params.questions.map((item, index) => {
      if (item.answer == array[index]) {
        ans = ans + 1;
      }
    });
    if (ans != Object.keys(route.params.questions).length) {
      setEvalArray(array);
      setTemp((ans / Object.keys(route.params.questions).length) * 100);
      fetchData();
      setShow(1);
      setSitch(!sitch);
    } else {
      try {
        const value = await AsyncStorage.getItem('user');

        const user_id = value ? JSON.parse(value).id : null;
        const factory_id = value ? JSON.parse(value).factory_id : null;

        const surveyId = route.params.id;

        const res = await axios.get(
          'https://infinitycsr.nbm-intl.com/public/api/surveyResponse/userId/$' +
            user_id +
            '/surveyId/$' +
            surveyId,
        );

        if (res.data == 1) {
          navigation.navigate('submitedSurvey');
        } else {
          let data = [];
          const obj = {
            user_id: user_id,
            factory_id: factory_id,
            survey_id: surveyId,
            answer: ans,
          };
          data.push(obj);

          const formData = new FormData();
          formData.append('questions', data);

          const requestData = {
            questions: data,
          };

          const response = await axios.post(
            'https://infinitycsr.nbm-intl.com/public/api/surveyResponse',
            requestData,
            {
              headers: {
                'Content-Type': 'application/json',
              },
            },
          );
          navigation.pop(1);
          const res = (ans / Object.keys(route.params.questions).length) * 100;
          navigation.navigate('SurveySubmit', res.toFixed(2));
        }
      } catch (error) {
        console.warn('Error submitting post request:', error);
      }
    }
  };
  if (loading) {
    return (
      <SafeAreaView style={styles.body}>
        <ActivityIndicator size="large" color="black" />
      </SafeAreaView>
    );
  }
  if (Object.keys(route.params.questions).length == 0) {
    return (
      <ImageBackground
        source={require('../assets/images/background-image.jpg')} // Replace with your image path
        style={styles.background}>
        <NoQuestionFound />
      </ImageBackground>
    );
  } else {
    return (
      <ImageBackground
        source={require('../assets/images/background-image.jpg')} // Replace with your image path
        style={styles.background}>
        <ScrollView style={styles.container}>
          {show ? (
            <View style={styles.tempBody}>
              <Text style={styles.btn}>
                {' '}
                {t('achieved')}
                {temp.toFixed(2)}% {t('score')}. {t('tryAgain')}.{' '}
              </Text>
            </View>
          ) : null}
          {route.params.questions.map((item, index) => (
            <Questions
              answer={(data: any) => {
                data != array[index]
                  ? (array[index] = data)
                  : (array[index] = array[index]);
              }}
              item={item}
              phase={show ? 'eval' : 'exam'}
              sitch={sitch}
              color={
                show == 0
                  ? 'black'
                  : evalArray[index] == item.answer
                  ? 'green'
                  : 'red'
              }
            />
          ))}
          <Button onPress={evaluate} title="Submit" />
        </ScrollView>
      </ImageBackground>
    );
  }
};

export default ViewSurvey;

const styles = StyleSheet.create({
  container: {
    display: 'flex',
    flexDirection: 'column',
  },
  text: {
    marginLeft: 6,
    fontSize: 16,
    fontWeight: 'bold',
    marginBottom: 5,
  },
  body: {
    height: '100%',
    alignItems: 'center',
    justifyContent: 'center',
  },
  tempBody: {
    backgroundColor: 'white',
    borderRadius: 5,
    padding: 5,
    marginHorizontal: 8,
    marginVertical: 3,
    marginTop: 6,
  },
  btn: {
    color: 'red',
    fontSize: 18,
    fontWeight: 'bold',
  },
  background: {
    height: '100%',
    width: '100%',
    resizeMode: 'cover',
  },
});
