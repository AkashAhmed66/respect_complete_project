import { ImageBackground, StyleSheet, Text, View } from 'react-native'
import React from 'react'
import { useTranslation } from 'react-i18next';

const SubmittedSurvey = () => {
    const {t} = useTranslation();
    return(
        <ImageBackground 
                    source={require('../assets/images/background-image.jpg')} // Replace with your image path
                    style={styles.background}
                >
        <View style={styles.body}>
            <Text style={styles.notfound}> {t('alreadySubmited')}...</Text>
        </View>
        </ImageBackground>
    )
}

export default SubmittedSurvey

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
})