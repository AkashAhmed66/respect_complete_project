import { StyleSheet, Text, View } from 'react-native'
import React from 'react'

const UserResponse = ({response}) => {
  return (
    <View style={[styles.userResponse, styles.container]}>
      <Text style={{color: 'white'}}>{response.response}</Text>
    </View>
  )
}

export default UserResponse

const styles = StyleSheet.create({
    container: {
        padding: 10,
        marginVertical: 5,
        borderRadius: 5,
        maxWidth: '80%',
        marginRight: 5,
    },
    userResponse: {
        alignSelf: 'flex-end',
        backgroundColor: '#4940db', // Light green for user messages
    }
})