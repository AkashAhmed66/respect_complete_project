import { StyleSheet, Text, View } from 'react-native'
import React, { useContext, useEffect } from 'react'
import Surveys from '../components/Surveys'
import HappySurveys from '../components/HappySurveys'
import { useNavigation } from '@react-navigation/native'
import ChangeProfileContext from '../context/ChangeProfileContext'
import AsyncStorage from '@react-native-async-storage/async-storage'

const HappySurvey = () => {
  const navigation = useNavigation();
  const a = useContext(ChangeProfileContext)

  useEffect(() => {
    const unsubscribe = navigation.addListener('focus', async () => {
      navigation.setOptions({ tabBarBadge: null });
      await AsyncStorage.setItem('ticket', JSON.stringify(0));
      a.flushCounter('survey_count')
    });
    return unsubscribe;
  }, [navigation]);
  
  return (
    <View>
      <HappySurveys />
    </View>
  )
}

export default HappySurvey

const styles = StyleSheet.create({})