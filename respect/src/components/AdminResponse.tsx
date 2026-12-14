import { StyleSheet, Text, View } from 'react-native'
import React from 'react'
import { useTranslation } from 'react-i18next';

const AdminResponse = ({response, index}) => {
  const {t} = useTranslation();
  return (
    <View style={[styles.adminResponse, styles.container]}>
      {
      index == 0 ? 
      <Text style={{color: 'white'}}>{t('contactSoon')}</Text>:
      <Text style={{color: 'white'}}>{response.response}</Text>
      }
    </View>
  )
}

export default AdminResponse

const styles = StyleSheet.create({
    container: {
        padding: 10,
        marginVertical: 5,
        borderRadius: 5,
        maxWidth: '80%',
        marginLeft: 5,
    },
    adminResponse: {
        alignSelf: 'flex-start',
        backgroundColor: '#444446', // Light gray for admin messages
        color: 'white'
    }
})