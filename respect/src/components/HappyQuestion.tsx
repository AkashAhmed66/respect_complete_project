import { StyleSheet, Text, View } from 'react-native'
import React, { useEffect, useState } from 'react'
import HappyButton from './HappyButton'

const Questions = (props) => {
  const reslut = (data: any)=>{
    props.answer(data);
  }

  return (
    <View style={styles.body}>
      <Text style={styles.text}> {props.item.questions}</Text>
      <HappyButton dataFromChild = {reslut} item = {props.item}/>
    </View>
  )
}

export default Questions

const styles = StyleSheet.create({
    container:{
        display: 'flex',
        flexDirection: 'column',
    },
    text:{
        marginLeft: 6,
        fontSize: 16,
        fontWeight: 'bold',
        marginBottom: 5,
        color: 'black'
    },
    body: {
      backgroundColor: 'rgba(0, 0, 0, 0.1)', // Black color with 50% transparency
      borderRadius: 15,
      padding: 5,
      marginHorizontal: 8,
      marginVertical: 3,
    },
})