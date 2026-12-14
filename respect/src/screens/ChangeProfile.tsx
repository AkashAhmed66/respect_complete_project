import { Button, Image, ImageBackground, Modal, ActivityIndicator, Pressable, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native'
import React, { useContext, useState } from 'react'
import AsyncStorage from '@react-native-async-storage/async-storage';
import axios from 'axios';
import DocumentPicker from 'react-native-document-picker';
import { useTranslation } from 'react-i18next';
import MIcon from 'react-native-vector-icons/MaterialCommunityIcons';
import ImageResizer from 'react-native-image-resizer';
import { Platform } from 'react-native';
import RNFS from 'react-native-fs';
import ChangeProfileContext from '../context/ChangeProfileContext';

const ChangeProfile = () => {
    const [image, setImage] = useState<{ uri: string; name: string; type: string }[] | null>(null);
    const [please, setPlease] = useState(false);
    const [modalVisible, setModalVisible] = useState(false);
    const [uploading, setUploading] = useState(false);
    const { t } = useTranslation();
    const a = useContext(ChangeProfileContext);

    const handleSubmit = async () => {
        if (image == null) {
            setPlease(true);
            return;
        }
        setUploading(true);
        try {
            const value = await AsyncStorage.getItem('user');
            const user = value ? JSON.parse(value) : null;
            
            let resizedImage;
            let quality = 80;
            let imageSize = Infinity;

            while (imageSize > 100 * 1024 && quality > 40) {
                resizedImage = await ImageResizer.createResizedImage(
                    image[0].uri,
                    600,
                    600,
                    'JPEG',
                    quality,
                    0,
                    undefined,
                    false
                );
                const fileStat = await RNFS.stat(resizedImage.uri);
                imageSize = fileStat.size;
                quality -= 10;
            }

            if (!resizedImage) {
                console.log("Failed to resize image");
                setUploading(false);
                return;
            }

            const formData = new FormData();
            formData.append('image', {
                uri: Platform.OS === 'ios' ? resizedImage.uri.replace('file://', '') : resizedImage.uri,
                name: image[0].name || 'compressed_image.jpg',
                type: 'image/jpeg',
            });
            formData.append('id', user.id);

            const response = await axios.post(
                'https://infinitycsr.nbm-intl.com/public/api/change-profile',
                formData,
                { headers: { 'Content-Type': 'multipart/form-data' } }
            );

            const jsonValue = JSON.stringify(response.data);
            await AsyncStorage.setItem('user', jsonValue);
            a.update(response.data);

            setModalVisible(true);
            setUploading(false);
        } catch (error) {
            console.log(error);
            setUploading(false);
        }
    };

    const selectDoc = async () => {
        try {
            const selectedImage = await DocumentPicker.pick({ type: [DocumentPicker.types.images] });
            const validImages = selectedImage.map(img => ({
                uri: img.uri,
                name: img.name || 'unknown',
                type: img.type || 'image/jpg',
            }));
            setImage(validImages);
        } catch (err) {
            if (DocumentPicker.isCancel(err)) {
                console.warn('You canceled upload');
            } else {
                console.log(err);
            }
        }
    };

    return (
        <ImageBackground source={require('../assets/images/background-image.jpg')} style={styles.background}>
            <View>
                <Modal animationType="fade" transparent visible={modalVisible} onRequestClose={() => setModalVisible(false)}>
                    <View style={styles.modalBackground}>
                        <View style={styles.modalView}>
                            <Text style={{ color: 'green' }}>{t('uploadSucess')} !!!</Text>
                            <TouchableOpacity style={styles.customButton} onPress={() => setModalVisible(false)}>
                                <Text style={styles.buttonText}>{t('close')}</Text>
                            </TouchableOpacity>
                        </View>
                    </View>
                </Modal>
                <Text style={styles.topImage}>{t('selectImage')}</Text>
                <View style={{ display: 'flex', alignItems: 'center' }}>
                    {image && <Image style={styles.uploadImage} source={{ uri: image[0].uri }} />}
                </View>
                <View style={styles.imageContainer}>
                    <Pressable style={styles.upload} onPress={selectDoc}>
                        <Text style={{ color: 'black', fontSize: 20 }}>Upload</Text>
                        <MIcon name='camera-plus-outline' size={50} color='black' />
                    </Pressable>
                </View>
                {please && <Text style={styles.text}>{t('pleaseImage')} !!!</Text>}
                {uploading ? (
                    <ActivityIndicator size="large" color="blue" style={{ marginTop: 10 }} />
                ) : (
                    <TouchableOpacity style={styles.btn} onPress={handleSubmit}>
                        <Text style={{ color: 'white', textAlign: 'center' }}>{t('upload')}</Text>
                    </TouchableOpacity>
                )}
            </View>
        </ImageBackground>
    );
};

export default ChangeProfile;

const styles = StyleSheet.create({
    btn: {
        marginTop: 10,
        padding: 10,
        backgroundColor: 'blue',
        marginHorizontal: 8,
    },
    uploadImage: {
        height: 100,
        width: 100,
        marginLeft: 8,
        marginTop: 10,
    },
    text: {
        color: 'red',
        marginLeft: 8,
        marginTop: 5,
    },
    topImage: {
        marginLeft: 5,
        marginTop: 5,
        color: "black"
    },
    modalView: {
        width: 250,
        padding: 20,
        backgroundColor: 'white',
        borderRadius: 10,
        alignItems: 'center',
        elevation: 5,
        shadowColor: '#000',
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
    modalBackground: {
        flex: 1,
        justifyContent: 'center',
        alignItems: 'center',
        backgroundColor: 'rgba(0, 0, 0, 0.5)',
    },
    background: {
        height: '100%',
        width: '100%',
        resizeMode: 'cover',
    },
    imageContainer: {
        width: "100%",
        padding: 10,
    },
    upload: {
        backgroundColor: 'white',
        borderRadius: 15,
        display: 'flex',
        alignItems: 'center',
        elevation: 3,
        shadowColor: '#000',
        shadowOpacity: 0.1,
        shadowRadius: 3.5,
    },
});
