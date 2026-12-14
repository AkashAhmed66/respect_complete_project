import { Alert, Pressable, StyleSheet, Text, Touchable, TouchableOpacity, View } from 'react-native'
import React from 'react'
import i18n from '../helpers/i18n'; 
import { useNavigation } from '@react-navigation/native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useTranslation } from 'react-i18next';

const LanguageNameHome = (props : any) => {
  const navigation = useNavigation();
  const {t} = useTranslation();
  return (
    <TouchableOpacity style={styles.item} onPress={async ()=>{
            i18n.changeLanguage(props.item.nativename)
            await AsyncStorage.setItem('language', props.item.nativename);
            navigation.navigate("home")
        }}>
        <Text style={styles.itemText}>{t(props.item.name)}</Text>
    </TouchableOpacity>
  )
}

export default LanguageNameHome

const styles = StyleSheet.create({
    container: {
        flex: 1,
        padding: 8,
      },
      item: {
        padding: 15,
        backgroundColor: '#f9f9f9',
        marginVertical: 4,
        borderRadius: 15,
        elevation: 3, 
        shadowColor: '#000', 
        shadowOpacity: 0.1,
        shadowRadius: 3.5,
      },
      itemText: {
        fontSize: 16,
        color: '#333',
      },
})