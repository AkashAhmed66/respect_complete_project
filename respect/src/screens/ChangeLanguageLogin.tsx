import { ActivityIndicator, Button, FlatList, Image, ImageBackground, Pressable, SafeAreaView, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native'
import React from 'react'
import LinearGradient from 'react-native-linear-gradient'

import { useTranslation } from 'react-i18next'
import LanguageList from '../assets/json/LanguageList.json'
import LanguageName from '../components/LAnguageNameLogin'
const ChangeLanguageLogin = () => {
  const {t} = useTranslation();
  return (
    <><ImageBackground 
            source={require('../assets/images/background-image.jpg')} // Replace with your image path
            style={styles.background}
          >
         <View style={styles.container}>
        <FlatList
          data={LanguageList}
          keyExtractor={(item) => item.id} 
          renderItem={({item})=>(<LanguageName item = {item}/>)}
        />
      </View>
    </ImageBackground></>
  )
}

export default ChangeLanguageLogin

const styles = StyleSheet.create({
  container: {
    flex: 1,
    paddingVertical: 8,
    paddingHorizontal: 12
  },
  background: {
    height: '100%',
    width: '100%',
    resizeMode: 'cover',
  }
})