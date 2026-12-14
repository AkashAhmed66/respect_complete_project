import { ActivityIndicator, Button, ImageBackground, SafeAreaView, ScrollView, StyleSheet } from 'react-native'
import React, { useEffect, useState } from 'react'
import { StackActions, useNavigation } from '@react-navigation/native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import axios from 'axios';
import NoQuestionFound from './NoQuestionFound';
import HappyQuestion from '../components/HappyQuestion';
import { useTranslation } from 'react-i18next';

const ViewSurvey = ({route}) => {

  const navigation = useNavigation();
  const [loading, setLoading] = useState(true);
  const {t} = useTranslation();
  useEffect( ()=>{
    const fecthData = async () =>{
      try{
        const value = await AsyncStorage.getItem('user');
  
        const user_id = (value) ? JSON.parse(value).id : null;
  
        const survey_id = route.params.id;

        const url = 'https://infinitycsr.nbm-intl.com/public/api/happyResponse';
      
        
        const postData = {
          user_id: user_id,
          survey_id: survey_id
        };
        
        const response = await axios.post(url, postData);
        if(response.data == 1){
          navigation.pop(1)
          navigation.navigate('submitedSurveyHappy')
        }
        setLoading(false);
      }catch (err) {
        console.log(err);
      }
    }
    fecthData();
  }, [])

  let array = [];
  if(route.params && route.params.happy_questions) new Array(Object.keys(route.params.happy_questions).length).fill(0);

  const evaluate = async () => {
    try{
      const value = await AsyncStorage.getItem('user');
      
      const user_id = (value) ? JSON.parse(value).id : null;
      const factory_id = (value) ? JSON.parse(value).factory_id : null;
      
      const surveyId = route.params.id;
      

      let data = [];
      route.params.happy_questions.map((item, index) => {
        const obj = {
          user_id: user_id,
          factory_id: factory_id,
          survey_id: surveyId,
          answer: array[index],
          question_id: item.id
        };
        data.push(obj);
      })
  
      
      const formData = new FormData();
      formData.append('questions', data);
  
      const requestData = {
        questions: data
      };
      
      const response = await axios.post('https://infinitycsr.nbm-intl.com/public/api/happinessResponse', requestData, {
        headers: {
          'Content-Type': 'application/json'
        }
      });
      navigation.pop(1)
      console.log('happy submitted')
      navigation.navigate('happySubmitted');
    }catch (err) {
      console.log(err);
    }
  }
  if(loading){
    return (
      <SafeAreaView style={styles.body}>
        <ActivityIndicator size="large" color="black"/>
      </SafeAreaView>
    )
  }
  if(route.params && Object.keys(route.params.happy_questions).length == 0){
    return (
      <ImageBackground 
          source={require('../assets/images/background-image.jpg')} // Replace with your image path
          style={styles.background}
        >
        <NoQuestionFound />
      </ImageBackground>
      );
  }else{
    return (
      <ImageBackground 
          source={require('../assets/images/background-image.jpg')} // Replace with your image path
          style={styles.background}
        >
      <ScrollView style={styles.container}>
        {route.params.happy_questions.map((item, index)  => 
          <HappyQuestion item = {item} answer = {
              (data: any)=>{
                data != array[index] ? array[index] = data : array[index] = array[index]
              }
            }/>
          )
        }
        <Button onPress={evaluate} title='Submit'/>
      </ScrollView>
      </ImageBackground>
    );
  }
}

export default ViewSurvey

const styles = StyleSheet.create({
  container:{
    display: 'flex',
    flexDirection: 'column',
  },
  text:{
    marginLeft: 6,
    fontSize: 16,
    fontWeight: 'bold',
    marginBottom: 5,
  },
  body:{
    height: '100%',
    alignItems: 'center',
    justifyContent: 'center',
  },
  background: {
    height: '100%',
    width: '100%',
    resizeMode: 'cover',
  }
  
})