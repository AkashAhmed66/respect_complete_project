import { StyleSheet, Text, View } from 'react-native'
import React, { useContext, useEffect } from 'react'
import Surveys from '../components/Surveys'
import AsyncStorage from '@react-native-async-storage/async-storage';
import ChangeProfileContext from '../context/ChangeProfileContext';
import { useNavigation } from '@react-navigation/native';

const Survey = () => {
  const navigation = useNavigation();
  const a = useContext(ChangeProfileContext)

  useEffect(() => {
    const unsubscribe = navigation.addListener('focus', async () => {
      navigation.setOptions({ tabBarBadge: null });
      await AsyncStorage.setItem('ticket', JSON.stringify(0));
      a.flushCounter('quiz_count')
    });
    return unsubscribe;
  }, [navigation]);

  return (
    <View>
      <Surveys />
    </View>
  )
}

export default Survey

const styles = StyleSheet.create({})