import { ImageBackground, StyleSheet, Text, View, Image, TouchableOpacity } from 'react-native'
import React, { useTransition } from 'react'
import { useTranslation } from 'react-i18next';
import { useNavigation } from '@react-navigation/native';

const TicketSubmitSuccess = ({ route }) => {
    const {t} = useTranslation();
    const navigation = useNavigation();
    return(
        <ImageBackground 
            source={require('../assets/images/background-image.jpg')} // Replace with your image path
            style={styles.background}
        >
            <View style={styles.body}>
                <Image style={styles.image} source={require('../assets/images/cong.jpg')} />
                <Text style={styles.notfound}> {t('youGot')} {route.params}% {t('score')}</Text>
                <TouchableOpacity style={styles.button} onPress={()=>{navigation.navigate('survey')}}>
                    <Text style={styles.buttonText}>{t('ok')}</Text>
                </TouchableOpacity>
            </View>
        </ImageBackground>
    )
}

export default TicketSubmitSuccess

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
    },
    background: {
        height: '100%',
        width: '100%',
        resizeMode: 'cover',
    },
    image:{
        height: 150,
        width: '80%',
        borderRadius: 15,
        marginBottom: 10,
        elevation: 3, 
        shadowColor: '#000', 
        shadowOpacity: 0.1,
        shadowRadius: 3.5,
    },
    button: {
        width: '70%', // Half of the screen width
        backgroundColor:'#187dff',
        padding: 10,
        paddingHorizontal: 60,
        borderRadius: 25,
        alignItems: 'center',
        justifyContent: 'center',
        alignSelf: 'center', // Center horizontally
        marginVertical: 20,
    },
    buttonText: {
        color: '#FFF', 
        fontSize: 16, 
        fontWeight: 'bold',
    },
})