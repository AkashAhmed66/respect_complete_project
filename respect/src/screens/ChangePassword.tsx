import { Button, ImageBackground, Modal, Pressable, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native'
import React, { useState } from 'react'
import AsyncStorage from '@react-native-async-storage/async-storage';
import axios from 'axios';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';

const ChangePassword = () => {
    const {t} = useTranslation();
    const [old, setOld] = useState('');
    const [pass, setPass] = useState('');
    const [confirm, setConfirm] = useState('');
    const [center, setCenter] = useState('');
    const [modalVisible, setModalVisible] = useState(false);
    const [showPassword1, setShowPassword1] = useState(false);
    const [showPassword2, setShowPassword2] = useState(false);
    const [showPassword3, setShowPassword3] = useState(false);
    const handleSubmit = async () => {
        const value = await AsyncStorage.getItem('user');
        const user = value ? JSON.parse(value) : null;
        const requestData = {
            id: user.id,
            old: old,
            pass: pass,
            confirm: confirm,
          };
    
          try {
            const response = await axios.post('https://infinitycsr.nbm-intl.com/public/api/change-pass', requestData, {
              headers: {
                'Content-Type': 'application/json'
              }
            });

            if(response.data == 0){
                setCenter('Please try again')
                setModalVisible(true);
            }else{
                setCenter('Password Changed !!!')
                setOld('');
                setPass('');
                setConfirm('');
                setModalVisible(true);
            }

          } catch (error) {
            console.log(error)
          }
    }
    return (
      <ImageBackground 
                source={require('../assets/images/background-image.jpg')} // Replace with your image path
                style={styles.background}
              >
        <View>
            <Modal
                animationType="fade"
                transparent={true}
                visible={modalVisible}
                onRequestClose={() => setModalVisible(false)}
            >
                <View style={styles.modalBackground}>
                    <View style={styles.modalView}>
                        <Text style={styles.text}>{center}</Text>
                        <TouchableOpacity style={styles.customButton} onPress={() => setModalVisible(false)}>
                            <Text style={styles.buttonText}>Close</Text>
                        </TouchableOpacity>
                    </View>
                </View>
            </Modal>
          <Text style={{marginTop: 10, marginLeft: 10, marginBottom: 10, color: 'black'}}> {t('strongPass')} : </Text>


          <View style={styles.passwords}>
            <View style={styles.passwordContainer}>
              <TextInput
                placeholder={t('oldPass')}
                value={old}
                onChangeText={text => setOld(text)}
                style={styles.titleInput}
                placeholderTextColor="gray"
                secureTextEntry={!showPassword1}
              />
              <TouchableOpacity onPress={()=>{setShowPassword1(!showPassword1)}} style={styles.eyeIcon}>
                <Icon
                  name={showPassword1 ? 'eye' : 'eye-off'}
                  size={20}
                  color="#9a9a9a"
                />
              </TouchableOpacity>
            </View>

            <View style={styles.passwordContainer}>
            <TextInput
              placeholder={t('newPass')}
              value={pass}
              onChangeText={text => setPass(text)}
              style={styles.titleInput}
              placeholderTextColor="gray"
              secureTextEntry={!showPassword2}
            />
              <TouchableOpacity onPress={()=>{setShowPassword2(!showPassword2)}} style={styles.eyeIcon}>
                <Icon
                  name={showPassword2 ? 'eye' : 'eye-off'}
                  size={20}
                  color="#9a9a9a"
                />
              </TouchableOpacity>
            </View>

            <View style={styles.passwordContainer}>
            <TextInput
              placeholder={t('confirmPass')}
              value={confirm}
              onChangeText={text => setConfirm(text)}
              style={styles.titleInput}
              placeholderTextColor="gray"
              secureTextEntry={!showPassword3}
            />
              <TouchableOpacity onPress={()=>{setShowPassword3(!showPassword3)}} style={styles.eyeIcon}>
                <Icon
                  name={showPassword3 ? 'eye' : 'eye-off'}
                  size={20}
                  color="#9a9a9a"
                />
              </TouchableOpacity>
            </View>
          </View>

          
          
    
          <TouchableOpacity style={styles.btn} onPress={handleSubmit}>
            <Text style={{ color: 'white', textAlign: 'center' }}>{t('submit')}</Text>
          </TouchableOpacity>
        </View>
        </ImageBackground>
      )
}

export default ChangePassword

const styles = StyleSheet.create({
    detailInputStyle: {
        height: 100, 
        borderColor: 'gray', 
        borderWidth: 1, 
        marginBottom: 10,
        marginHorizontal: 8,
      },
      btn:{
        marginTop: 10, 
        padding: 10, 
        backgroundColor: 'blue',
        marginHorizontal: 8,
      },
      topicInput:{
        height: 40, 
        borderColor: 'gray', 
        borderWidth: 1, 
        marginBottom: 10,
        marginHorizontal: 8,
        marginTop: 10,
      },
      titleInput:{
        height: 40,  
        marginHorizontal: 8,
        color: 'black',
        backgroundColor: 'white',
        borderRadius: 10,
        flex: 1,
        width: '95%',
        paddingHorizontal: 5,
        
      },
      uploadImage:{
        height: 100,
        width: 100,
        marginLeft: 8,
      },
      topicRight:{
        position:'absolute',
        right: 7,
        top: 14,
      },
      container: {
        flex: 1,
        justifyContent: 'center',
        alignItems: 'center',
      },
      modalBackground: {
        flex: 1,
        justifyContent: 'center',
        alignItems: 'center',
        backgroundColor: 'rgba(0, 0, 0, 0.5)', // Semi-transparent background
      },
      modalView: {
        width: 250,
        padding: 20,
        backgroundColor: 'white',
        borderRadius: 10,
        alignItems: 'center',
        elevation: 5, // Shadow for Android
        shadowColor: '#000', // Shadow for iOS
        shadowOffset: { width: 0, height: 2 },
        shadowOpacity: 0.3,
        shadowRadius: 4,
      },
      customButton: {
        backgroundColor: '#6200EE',
        paddingVertical: 8,
        paddingHorizontal: 15,
        borderRadius: 8,
        marginTop: 10,
      },
      buttonText: {
        color: 'white',
        fontSize: 15,
        fontWeight: 'bold',
        textAlign: 'center',
      },
      text:{
        fontSize: 18,
        color: 'black',
      },
      passwordContainer: {
        flexDirection: 'row',
        alignItems: 'center',
        marginVertical: 5,
        backgroundColor: 'white',
        borderRadius: 10,
        width: '95%',
        elevation: 3, 
        shadowColor: '#000', 
        shadowOpacity: 0.1,
        shadowRadius: 3.5,
      },
      eyeIcon: {
        padding: 10,
      },
      passwords:{
        display: 'flex',
        alignItems: 'center',
      },
      background: {
        height: '100%',
        width: '100%',
        resizeMode: 'cover',
      },
})