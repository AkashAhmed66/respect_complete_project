import { Image, ImageBackground, SafeAreaView, ScrollView, StyleSheet, Text, TouchableOpacity, View } from 'react-native'
import React, { useEffect, useState } from 'react'
import { useNavigation } from '@react-navigation/native'
import AsyncStorage from '@react-native-async-storage/async-storage';
import axios from 'axios';
import YoutubeIframe from 'react-native-youtube-iframe';
import LinkExtractor from '../helpers/LinkExtractor';
import { useTranslation } from 'react-i18next';
import ImageViewing from "react-native-image-viewing";

const ViewTipScreen = ({ route }) => {
  const urlPref = 'https://respect.nbm-intl.com/images/';
  const navigation = useNavigation();
  const youtubeVideoId = (route.params.link) ? LinkExtractor.getYouTubeVideoID(route.params.link) : null;
  const {t} = useTranslation();
  const [isImageViewerVisible, setImageViewerVisible] = useState(false);
  
  useEffect(() => {
    const fetchData = async () => {
      try {
        const value = await AsyncStorage.getItem('user');
        const userId = (value) ? JSON.parse(value).id : null;

        // const response = await axios.get('https://infinitycsr.nbm-intl.com/public/api/surveyResponse/userId/$'+ userId + '/surveyId/$' + surveyId);

        var url = "https://infinitycsr.nbm-intl.com/public/api/notification-queue";
        const postData = {
          type: "tips",
          not_id: route.params.id,
          user_id: userId
        };
        
        const response = await axios.post(url, postData);
      } catch (error) {
          console.warn('Error submitting post request:', error);
      }
    }
    fetchData();
  }, []);
  return (
    <ImageBackground 
              source={require('../assets/images/background-image.jpg')} // Replace with your image path
              style={styles.background}
              >
    <ScrollView style={{margin: 8}}>
      {
        (youtubeVideoId)?<SafeAreaView style={styles.container}>
          <View style={styles.videoContainer}>
            <YoutubeIframe
              height={250}
              videoId={youtubeVideoId} // Replace with your YouTube video ID
            />
          </View>
        </SafeAreaView>:
        <TouchableOpacity onPress={() => setImageViewerVisible(true)}>
          <Image style={styles.img} source={{ uri: urlPref + route.params.imageUrl }} />
        </TouchableOpacity>
      
    }
      {/* Image Viewer Modal */}
      <ImageViewing
        images={[{ uri: urlPref + route.params.imageUrl }]}
        imageIndex={0}
        visible={isImageViewerVisible}
        onRequestClose={() => setImageViewerVisible(false)}
      />
      <View style={styles.body}>
        <Text style={styles.title}>{route.params.title}</Text>
      </View>
      <View style={styles.author}>
        <Text style={styles.authorText}>{route.params.description}</Text>
        <Text style={styles.authorText}>{t('from')},</Text>
        <Text style={styles.authorText}>{route.params.author}</Text>
      </View>
    </ScrollView>
    </ImageBackground>
  )
}

export default ViewTipScreen

const styles = StyleSheet.create({
  body:{
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#f5f5f5',
    borderRadius: 15,
    textAlign: 'center',
    marginVertical: 5,
    padding: 5,
  },
  img:{
      height: 300,
      width: '100%',
      margin: 3,
      borderRadius: 15,
  },
  title:{
    alignItems: 'center',
    justifyContent: 'center',
    color: 'black',
    fontSize: 25,
    textAlign: 'center',
    backgroundColor: '#f5f5f5',
  },
  detail:{
    fontSize: 16,
    justifyContent: 'space-evenly',
    color: 'black'
  },
  author: {
    padding: 16,             
    backgroundColor: '#f5f5f5',
    borderRadius: 15,                 
  },
  authorText: {
      fontSize: 16,          
      color: '#333',       
      marginBottom: 8,    
  },
  background: {
    height: '100%',
    width: '100%',
    resizeMode: 'cover',
  }
})