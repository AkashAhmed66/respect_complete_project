import { FlatList, ImageBackground, Pressable, StyleSheet, Text, TouchableOpacity, View } from 'react-native'
import React from 'react'
import LanguageList from '../assets/json/LanguageList.json'
import LanguageName from '../components/LanguageName';
import LanguageNameHome from '../components/LanguageNameHome';

const ChangeLanguageHome = () => {
 
  return (
    <ImageBackground 
        source={require('../assets/images/background-image.jpg')} // Replace with your image path
        style={styles.background}
      >
      <View style={styles.container}>
        <FlatList
          data={LanguageList}
          keyExtractor={(item) => item.id} 
          renderItem={({item})=>(<LanguageNameHome item = {item}/>)}
        />
      </View>
    </ImageBackground>
  )
}

export default ChangeLanguageHome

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