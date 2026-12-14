import { ActivityIndicator, Alert, Image, ImageBackground, Modal, Pressable, ScrollView, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native'
import React, { Children, useEffect, useState } from 'react'
import DocumentPicker  from 'react-native-document-picker';
import Icon from 'react-native-vector-icons/Entypo';
import { StackActions, useNavigation } from '@react-navigation/native';
import ChooseTopic from './ChooseTopic';
import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';
import messaging from '@react-native-firebase/messaging';
import Clipboard from '@react-native-clipboard/clipboard';
import { useTranslation } from 'react-i18next';
import { RadioButton } from 'react-native-paper';
import ImageResizer from 'react-native-image-resizer';
import { Platform } from 'react-native';
import RNFS from 'react-native-fs';

const CreateTicket = () => {
  const [topic, setTopic] = useState('');
  const [title, setTitle] = useState('');
  const [detail, setDetail] = useState('');
  const [image, setImage] = useState(null);
  const [show, setShow] = useState(false);
  const [user, setUser] = useState(null);
  const [fcm, setFcm] = useState('');
  const [checked, setChecked] = useState(0);
  const [uploading, setUploading] = useState(false);

  const navigation = useNavigation();
  const {t} = useTranslation();

  const copyToClipboard = async () => {
    await Clipboard.setString(fcm);
    Alert.alert('Copied to clipboard');
  };

  const fetchData = async () => {
    try {
      const value = await AsyncStorage.getItem('user');
      const userr = JSON.parse(value);
      
      await messaging().registerDeviceForRemoteMessages();
      const token = await messaging().getToken();
      setFcm(token);

      setUser(userr);
    } catch (err) {
      console.log(err);
    }
  };

  useEffect(() => {
    fetchData();
  }, []);

  const selectDoc = async () => {
    try{
      const selectedImage = await DocumentPicker.pick({
        type: [DocumentPicker.types.images],
      });
      setImage(selectedImage);
    }catch(err){
      if(DocumentPicker.isCancel(err)){
        console.warn('You cancel upload');
      }else{
        console.log(err)
      }
    }
}
  const handleChildData = (childData)=>{
    setShow(childData);
  }
  
  const handleChildTopic = (childData)=>{
    setTopic(childData);
  }
  
  
  const handleSubmit = async () => {
    setUploading(true);
    if (image == null) {
      const requestData = {
        topic: topic,
        title: title,
        user_id: user.id,
        details: detail,
        factory_id: user.factory_id,
        anonymus: checked
      };
  
      try {
        const response = await axios.post(
          'https://infinitycsr.nbm-intl.com/public/api/tickets',
          requestData,
          { headers: { 'Content-Type': 'application/json' } }
        );
        setUploading(false);
        navigation.dispatch(StackActions.replace('ticketSubmitSuccess'));
      } catch (error) {
        console.log(error);
      }
    } else {
      try {
        let resizedImage;
        let quality = 80; // Start with 80% quality
        let imageSize = Infinity;
  
        // Keep reducing quality until image is below 100 KB
        while (imageSize > 100 * 1024 && quality > 40) {
          resizedImage = await ImageResizer.createResizedImage(
            image[0].uri,  // Original image URI
            600,           // Reduce width (adjustable)
            600,           // Reduce height (adjustable)
            'JPEG',        // Format (JPEG for better compression)
            quality,       // Quality percentage
            0,             // No rotation
            undefined,     // Output path
            false          // No EXIF data (reduces size)
          );
  
          // Get the file size after compression
          const fileStat = await RNFS.stat(resizedImage.uri);
          imageSize = fileStat.size;
  
          // Reduce quality further if necessary
          quality -= 10;
        }
  
        if (!resizedImage) {
          console.log("Failed to resize image");
          return;
        }
  
        const formData = new FormData();
        formData.append('image', {
          uri: Platform.OS === 'ios' ? resizedImage.uri.replace('file://', '') : resizedImage.uri,
          name: image[0].name || 'compressed_image.jpg',
          type: 'image/jpeg',
        });
  
        formData.append('topic', topic);
        formData.append('title', title);
        formData.append('details', detail);
        formData.append('factory_id', user.factory_id);
        formData.append('user_id', user.id);
        formData.append('anonymus', checked ? 1 : 0);
  
        const response = await axios.post(
          'https://infinitycsr.nbm-intl.com/public/api/tickets',
          formData,
          { headers: { 'Content-Type': 'multipart/form-data' } }
        );
        setUploading(false);
        navigation.navigate('ticketSubmitSuccess');
      } catch (error) {
        console.log(error);
      }
    }
    setUploading(false);
  };

  return (
    <ImageBackground 
      source={require('../assets/images/background-image.jpg')} // Replace with your image path
      style={styles.background}
      >
    <ScrollView keyboardShouldPersistTaps="handled">
      <Modal
        visible={show}
      > 
          <ChooseTopic onChildData={handleChildData} onChildTopic={handleChildTopic} />
      </Modal>
      {/* <Text style={{marginTop: 10, marginLeft: 5, color: 'black'}}> {t('describeIssue')} </Text> */}
      <View style={styles.ask}>
        <View style={styles.askInside}>
          <Text style={{ fontSize: 14, color: "black", marginLeft: 10, fontWeight: 'bold' }}>{t('disclose')}</Text>
          <View style={styles.agreement}>
            <Text style={{ fontSize: 14, color: "black", fontWeight: 'bold', marginLeft: 10}}>{t('yes')}</Text>
            <RadioButton
              value="yes"
              status={checked == 1 ? 'checked' : 'unchecked'}
              onPress={() => setChecked(!checked)}
            />
          </View>
          <View style={styles.agreement}>
            <Text style={{ fontSize: 14, color: "black", fontWeight: 'bold', marginLeft: 5}}>{t('no')}</Text>
            <RadioButton
              value="no"
              status={checked == 0 ? 'checked' : 'unchecked'}
              onPress={() => setChecked(!checked)}
            />
          </View>
        </View>
      </View>
      <Pressable
        onPress={()=>setShow(true)}
        style={styles.typeView}
      >
        <TextInput
          placeholder={t('pleaseTopic')}
          value={t(topic)}
          onChangeText={text => setTopic(text)}
          style={styles.topicInput}
          editable={false}
          placeholderTextColor="black"
        />
        <Icon style={styles.topicRight} name='chevron-small-right' size={30} />
      </Pressable>
      <TextInput
        placeholder={t('pleaseTitle')}
        value={title}
        onChangeText={text => setTitle(text)}
        style={styles.titleInput}
        placeholderTextColor="black"
      />
      <TextInput
        placeholder={t('pleaseDetails')}
        value={detail}
        onChangeText={text => setDetail(text)}
        multiline
        numberOfLines={30}
        style={styles.detailInputStyle}
        placeholderTextColor="black"
      />
      <Pressable style={{display: 'flex', justifyContent: 'center', alignItems: 'center'}} onPress={selectDoc}>
        {
          (image == null) ? null:
          <Image style={styles.uploadImage} source={{uri : image[0].uri}} />
        }
      </Pressable>      
      <View style={styles.imageContainer}>
        <View style={styles.imageContainerinside}>
        <Text style={{color : 'black', fontWeight: 'bold'}}>Upload Image</Text>
        <Pressable onPress={selectDoc}>
            <Image style={styles.uploadImage} source={require('../assets/images/add-photo.jpg')} />
        </Pressable>
        </View>
      </View>
      {uploading ? (
        <ActivityIndicator size="large" color="blue" style={{ marginTop: 10 }} />
      ) : (
        <TouchableOpacity style={styles.btn} onPress={handleSubmit}>
          <Text style={{ color: 'white', textAlign: 'center' }}>{t('submit')}</Text>
        </TouchableOpacity>
      )}
      {/* <TouchableOpacity onPress={handleSubmit} style={styles.btn}>
        <Text style={{ color: 'white', textAlign: 'center' }}>{t('submit')}</Text>
      </TouchableOpacity> */}
    </ScrollView>
    </ImageBackground>
  )
}

export default CreateTicket

const styles = StyleSheet.create({
  detailInputStyle: {
    height: 300, 
    marginBottom: 10,
    marginHorizontal: 8,
    color: 'black',
    backgroundColor: 'white',
    borderRadius: 15,
    elevation: 3, 
    shadowColor: '#000', 
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
    paddingLeft: 10,
    fontSize: 14
  },
  btn:{
    marginTop: 10, 
    padding: 10, 
    backgroundColor: 'blue',
    marginHorizontal: 8,
  },
  topicInput:{
    height: 40, 
    marginBottom: 10,
    marginHorizontal: 8,
    marginTop: 10,
    color: 'black',
    borderRadius: 15,
    backgroundColor: 'white',
    fontWeight: 'bold',
    paddingLeft: 10,
    borderWidth: 2,
    borderColor: 'rgba(0,0,0,0.04)',
  },
  titleInput:{
    color: 'black',
    height: 40, 
    marginBottom: 10,
    marginHorizontal: 8,
    backgroundColor: 'white',
    borderRadius: 15,
    elevation: 3, 
    shadowColor: '#000', 
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
    paddingLeft: 10,
    fontSize: 14
  },
  uploadImage:{
    height: 80,
    width: 80,
    marginLeft: 8,
  },
  topicRight:{
    color: 'black',
    position:'absolute',
    right: 7,
    top: 14,
  },
  background: {
    height: '100%',
    width: '100%',
    resizeMode: 'cover',
  },
  ask:{
    display: 'flex',
    flexDirection: 'row', 
    alignItems: 'center',
    justifyContent: 'center',
    width: '100%',
    marginTop: 10
  },
  askInside:{
    flexDirection: 'row', 
    alignItems: 'center',
    backgroundColor: 'rgba(255, 0, 0, 0.3)',
    width: '96%',
    display: 'flex',
    borderRadius: 15,
  },
  imageContainer:{
    display: 'flex',
    justifyContent: 'center',
    alignItems: 'center',
  },
  imageContainerinside:{
    display: 'flex',
    flexDirection: 'row',
    alignItems: 'center',
  },
  agreement:{
    display: 'flex',
    flexDirection: 'row',
    alignItems: 'center',
    marginLeft: 5,
  }
})