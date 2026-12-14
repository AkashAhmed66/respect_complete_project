import { Pressable, StyleSheet, Text, View } from 'react-native'
import React from 'react'
import EIcon from 'react-native-vector-icons/Entypo';
import { useNavigation } from '@react-navigation/native';

const PlusButton = () => {
    const navigation = useNavigation();
    return (
    <Pressable onPress={()=>{
        navigation.navigate('createTicket')
    }}>
        <EIcon name='plus' size={30} style={styles.btn}/>
    </Pressable>
    )
}

export default PlusButton

const styles = StyleSheet.create({
    btn:{
        color: '#0333f5',
    }
})