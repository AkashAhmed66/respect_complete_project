import { StyleSheet, Text, View } from 'react-native'
import React from 'react'

const Counter = ({counter}) => {

    if(counter > 0){
        return (
        <View style={{
            position: 'absolute',
            top: -5,
            right: -5,
            backgroundColor: 'red',
            borderRadius: 10,
            width: 20,
            height: 20,
            justifyContent: 'center',
            alignItems: 'center'
            }}>
            <Text style={{ color: 'white', fontSize: 12 }}>{counter}</Text>
            </View>
        )
    }else{
        return null;
    }
}

export default Counter

const styles = StyleSheet.create({})