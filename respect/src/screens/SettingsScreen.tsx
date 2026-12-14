import { Image, ImageBackground, Modal, Pressable, StyleSheet, Text, View } from 'react-native'
import React, { useState } from 'react'
import { useNavigation } from '@react-navigation/native';
import { useTranslation } from 'react-i18next';
import MIcon from 'react-native-vector-icons/MaterialIcons';

const SettingsScreen = () => {
    const [show, setShow] = useState(false);
    const navigation = useNavigation();
    const {t} = useTranslation();

    return (
        <ImageBackground 
            source={require('../assets/images/background-image.jpg')} // Replace with your image path
            style={styles.background}
            >
        <View style={styles.body}>
            <Pressable style={styles.menu}>
                <Pressable style={styles.texts} onPress={()=>{navigation.navigate('changeLanguage')}}>
                    <View style={styles.leftSide}>
                        <Image 
                            source={require('../assets/images/translate.jpg')} 
                            style={styles.menuIcon}
                        />    
                        <Text style={styles.leftText}> {t('language')} </Text>
                    </View>
                    <Text style={styles.rightText}> {t("lang")} </Text>
                </Pressable>
            </Pressable>
            <Pressable style={styles.menu} onPress={()=> setShow(true)}>
            <View style={styles.texts}>
                <View style={styles.leftSide}>
                    <Image 
                        source={require('../assets/images/Version.jpg')} 
                        style={styles.menuIcon}
                    />  
                    <Text style={styles.leftText}> {t('Version')} </Text>
                </View>
                <Text style={styles.rightText}> {t('versionNumber')} </Text>
            </View>
            </Pressable>
            <Pressable style={styles.menu} onPress={()=>navigation.navigate('changePassword')}>
                <View style={styles.texts}>
                    <View style={styles.leftSide}>
                        <Image 
                            source={require('../assets/images/key.jpg')} 
                            style={styles.menuIcon}
                        />  
                        <Text style={styles.leftText}> {t('ChangePass')} </Text>
                    </View> 
                </View>
            </Pressable>
            <Pressable style={styles.menu} onPress={()=>navigation.navigate('profile')}>
                <View style={styles.texts}>
                    <View style={styles.leftSide}>
                        <Image 
                            source={require('../assets/images/user555.jpg')} 
                            style={styles.menuIcon}
                        />  
                        <Text style={styles.leftText}> {t('ChangeProfile')} </Text>
                    </View> 
                </View>
            </Pressable>
            <Modal visible={show} transparent={true} animationType="slide">
                <View style={styles.modalOverlay}>
                    <View style={styles.modal}>
                        <Pressable style={styles.closeButton} onPress={() => setShow(false)}>
                            <Text style={styles.closeButtonText}>×</Text>
                        </Pressable>
                        <Text style={styles.modalContent}>{t('Version')} {t('versionNumber')}</Text>
                    </View>
                </View>
            </Modal>
        </View>
        </ImageBackground>
    )
}

export default SettingsScreen

const styles = StyleSheet.create({
    body:{
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        justifyContent: 'center',
        marginTop: 5,
    },
    menu:{
        height: 60,
        backgroundColor: 'white',
        justifyContent: 'center',
        marginBottom: 5,
        width: '95%',
        borderRadius: 15,
        elevation: 3, 
        shadowColor: '#000', 
        shadowOpacity: 0.1,
        shadowRadius: 3.5,
    },
    texts:{
        display: 'flex',
        flexDirection: 'row',
        margin: 10,
    },
    rightText:{
        position: 'absolute',
        right: 10,
        color: 'black'
    },
    leftText:{
        marginLeft: 5,
        color: 'black',
    },
    modalOverlay: {
        flex: 1,
        backgroundColor: 'rgba(0, 0, 0, 0.5)',
        justifyContent: 'center',
        alignItems: 'center',
    },
    modal: {
        width: 250,
        padding: 20,
        backgroundColor: 'white',
        borderRadius: 10,
        alignItems: 'center',
    },
    closeButton: {
        position: 'absolute',
        top: 10,
        right: 10,
    },
    closeButtonText: {
        fontSize: 24,
        color: 'black',
    },
    modalTitle: {
        fontSize: 18,
        fontWeight: 'bold',
        marginBottom: 10,
    },
    modalContent: {
        fontSize: 16,
        color: 'black',
    },
    background: {
        height: '100%',
        width: '100%',
        resizeMode: 'cover',
    },
    menuIcon:{
    height: 30,
    width: 30
    },
    leftSide:{
    display: 'flex',
    flexDirection: 'row',
    justifyContent: "center",
    alignItems: "center"
    }
})