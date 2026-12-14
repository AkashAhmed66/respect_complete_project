import { StyleSheet, Text, View } from 'react-native'
import React from 'react'
import { useTranslation } from 'react-i18next'

const NoQuestionFound = () => {
  const {t} = useTranslation();
  return (
    <View style={styles.body}>
        <Text style={styles.notfound}> {t('noData')}...</Text>
    </View>
  )
}

export default NoQuestionFound

const styles = StyleSheet.create({
    body:{
        height: '100%',
        alignItems: 'center',
        justifyContent: 'center',
    },
    notfound:{
      alignItems: 'center',
      justifyContent: 'center',
      fontSize: 20,
      color: 'black',
  }
})