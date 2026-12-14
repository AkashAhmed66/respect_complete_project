import { FlatList, ImageBackground, Pressable, StyleSheet, Text, TouchableOpacity, View } from 'react-native'
import React from 'react'
import LanguageList from '../assets/json/LanguageList.json'
import i18n from '../helpers/i18n'; 
import LanguageName from '../components/LanguageName';

const ChangeLanguage = () => {
 
  return (
    <ImageBackground 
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
    </ImageBackground>
  )
}

export default ChangeLanguage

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
});