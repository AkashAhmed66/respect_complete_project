import { ActivityIndicator, FlatList, Image, ImageBackground, ScrollView, StyleSheet, Text, View } from 'react-native'
import React, { useContext, useEffect, useState } from 'react'
import Survey from './Survey'
import axios from 'axios'
import AsyncStorage from '@react-native-async-storage/async-storage'
import DateFormatter from '../helpers/DateFormatter'
import HappySurvey from './HappySurvey'
import messaging from '@react-native-firebase/messaging';
import NoQuestionFound from '../screens/NoQuestionFound'
import { useTranslation } from 'react-i18next'
import ChangeProfileContext from '../context/ChangeProfileContext'

const HappySurveys = () => {
  const {t} = useTranslation()
  const [data, setData] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [refresh, setRefresh] = useState(false)
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const a = useContext(ChangeProfileContext)
  
  const fetchData = async (pageNum = 1, isRefreshing = false) => {
    try {
      if (pageNum === 1) {
        setLoading(true);
      } else {
        setLoadingMore(true);
      }

      const value = await AsyncStorage.getItem('user');
      const user = JSON.parse(value);
      const countOccurrences = (object, array) => {
        return array.filter(item => item.not_id === object.id && item.user_id === user.id && item.type == 'happy').length;
      };
      
      const response = await axios.get('https://infinitycsr.nbm-intl.com/public/api/happiness/' + user.factory_id + '?page=' + pageNum);   
      const seen = await axios.get('https://infinitycsr.nbm-intl.com/public/api/notification-queue');   
      const now = DateFormatter.getFormattedDate();

      var tempData = new Array();
      const responseData = response.data.data || response.data;
      responseData.map(item =>{
        var array = (item.departments != null) ? item.departments.split(',').map(dept => dept.trim())  : null;
        if(item.factory_id == 0 && (now >= item.date && now <= item.endDate)){
          const cnt = countOccurrences(item, seen.data);
          item.cnt = cnt;
          tempData.push(item);
        }else if((array != null && array.includes(user.department) && (now >= item.date && now <= item.endDate))){
          const cnt = countOccurrences(item, seen.data);
          item.cnt = cnt;
          tempData.push(item);
        }
      })
      tempData.reverse()

      if (pageNum === 1 || isRefreshing) {
        setData(tempData);
      } else {
        setData(prevData => [...prevData, ...tempData]);
      }

      const hasMoreData = response.data.current_page < response.data.last_page;
      setHasMore(hasMoreData);
      setPage(pageNum);
      setLoading(false);
      setLoadingMore(false);
    } catch (err) {
      setError(err);
      setLoading(false);
      setLoadingMore(false);
    }
  };

  const handleRefresh = () => {
    setRefresh(true);
    setPage(1);
    setHasMore(true);
    fetchData(1, true);
    setRefresh(false);
  }

  const handleLoadMore = () => {
    if (!loadingMore && hasMore) {
      fetchData(page + 1);
    }
  };

  const renderFooter = () => {
    if (!loadingMore) return null;
    return (
      <View style={{ padding: 10, alignItems: 'center' }}>
        <ActivityIndicator size="small" color="#0000ff" />
      </View>
    );
  };

  useEffect(() => {
    fetchData();
    a.updateCounter();
  }, [a.surveyCount]);

  useEffect(() => {
    // Handle the case when the app is running
    messaging().onMessage(async remoteMessage => {
      fetchData(remoteMessage);
      a.updateCounter();
      
    });
    messaging().onNotificationOpenedApp(remoteMessage => {
        if (remoteMessage) {
          fetchData(remoteMessage);
          a.updateCounter();
          
        }
      }
    );
    messaging().setBackgroundMessageHandler(async remoteMessage => {
      console.log('happySurveys');
      fetchData(remoteMessage);
      a.updateCounter();
      
    });
    messaging().getInitialNotification().then(remoteMessage => {
      if (remoteMessage) {
        fetchData(remoteMessage);
        a.updateCounter();
        
      }
    });
  }, []);

  if (loading) {
    return (
      <View style={styles.container}>
        <ActivityIndicator size="large" color="#0000ff" />
      </View>
    );
  }

  if (error) {
    return (
      <View style={styles.container}>
        <Text style={styles.errorText}>Error: {error.message}</Text>
      </View>
    );
  }
  return (
    <ImageBackground 
          source={require('../assets/images/background-image.jpg')} // Replace with your image path
          style={styles.background}
          >
    <ScrollView style={{marginHorizontal: 8}}>
      <View style={styles.upperImage} >
        <Image style={styles.theImage} source={require('../assets/images/satisfaction5555.jpg')} resizeMode="contain"/>
      </View>
      <View style={styles.surveyContainer}>
        {
          (data.length == 0) ? (
            <View style={styles.noDataContainer}>
              <Text style={styles.noDataText}>{t('noSurvey')}</Text>
            </View>
          ) : (
            <FlatList
              data={data}
              keyExtractor={(item, index) => item.id + '_' + index}
              renderItem={({item})=>(<HappySurvey item = {item}/>)}
              refreshing={refresh}
              onRefresh={handleRefresh}
              onEndReached={handleLoadMore}
              onEndReachedThreshold={0.5}
              ListFooterComponent={renderFooter}
            />
          )
        }
      </View>
    </ScrollView>
    </ImageBackground>
  )
}

export default HappySurveys

const styles = StyleSheet.create({
    text:{
        fontWeight: "bold",
        fontSize: 16,
        marginTop: 5,
        marginBottom: 7,
    },
    surveyContainer:{
      
    },
    background: {
      height: '100%',
      width: '100%',
      resizeMode: 'cover',
    },
    upperImage:{
      height: 220,
      display: 'flex',
      justifyContent: 'center',
      alignItems: 'center',
      backgroundColor: 'white',
      borderRadius: 10,
      margin: 5
    },
    theImage:{
      height: '90%',
      width: '90%',
    },
    noDataContainer: {
      minHeight: 200,
      backgroundColor: 'white',
      borderRadius: 10,
      margin: 5,
      padding: 20,
      justifyContent: 'center',
      alignItems: 'center',
    },
    noDataText: {
      fontSize: 18,
      color: '#666',
      fontWeight: '500',
      textAlign: 'center',
    }
})