import { StyleSheet, Text, View, ImageBackground } from 'react-native'
import React from 'react'
import { useTranslation } from 'react-i18next';

const Welcome = () => {
  let date = new Date();
  const {t} = useTranslation();
  return (
    <View style={{marginHorizontal: 8}}>
        <ImageBackground source = {require('../assets/images/welcome-bg.jpg')}>
            <View style={styles.body}>
                <Text style={styles.bold}> {date.getDate()}/{date.getMonth()}/{date.getFullYear()} </Text>
                <Text style={styles.text}> Employee App </Text>
                <Text style={styles.text}> {t('Welcome')} Respect </Text>
            </View>
        </ImageBackground>
    </View>
  )
}

export default Welcome

const styles = StyleSheet.create({
    body:{
        height: 150,
        padding: 8
    },
    text:{
        color: 'white',
        fontSize: 12,
    },
    bold:{
        color: 'white',
        fontWeight: 'bold',
        fontSize: 12,
    }
})