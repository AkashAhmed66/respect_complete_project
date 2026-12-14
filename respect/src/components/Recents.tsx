import { StyleSheet, Text, View, ScrollView, ActivityIndicator, FlatList, Alert } from 'react-native'
import React, { useContext, useEffect, useState } from 'react'
import Notice from './Notice'
import axios from 'axios'
import AsyncStorage from '@react-native-async-storage/async-storage'
import DateFormatter from '../helpers/DateFormatter'
import messaging from '@react-native-firebase/messaging';
import { useNavigation } from '@react-navigation/native'
import { useTranslation } from 'react-i18next'
import ChangeProfileContext from '../context/ChangeProfileContext'

const Recents = () => {
  const {t} = useTranslation()
  const [data, setData] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [refresh, setRefresh] = useState(false)
  const navigation = useNavigation();
  const a = useContext(ChangeProfileContext)
  
  const fetchData = async (url1: string) => {
    try {
      const value = await AsyncStorage.getItem('user');
      const user = JSON.parse(value);
      const now = DateFormatter.getFormattedDate();
      const countOccurrences = (object, array) => {
        return array.filter(item => item.not_id === object.id && item.user_id === user.id && item.type == 'notice').length;
      };
      const response = await axios.get(url1 + user.factory_id);
      const seen = await axios.get('https://infinitycsr.nbm-intl.com/public/api/notification-queue');

      var tempData = new Array();
      response.data.map(item =>{
        var array = (item.departments != null) ? item.departments.split(',').map(dept => dept.trim())  : null;
        if(item.factory_id == 0 && now >= item.date){
          const cnt = countOccurrences(item, seen.data);
          item.cnt = cnt;
          tempData.push(item);
        }else if((array != null && array.includes(user.department) && now >= item.date)){
          const cnt = countOccurrences(item, seen.data);
          item.cnt = cnt;
          tempData.push(item);
        }
      })
      tempData.reverse()
      if(tempData.length > 0)setData((prevData) => [...prevData, tempData[0]]);
      setLoading(false);
    } catch (err) {
      setError(err);
      setLoading(false);
    }
  };

  const recents = () => {
    setData([]);
    fetchData('https://infinitycsr.nbm-intl.com/public/api/notice/');
    fetchData('https://infinitycsr.nbm-intl.com/public/api/tips/');
    fetchData('https://infinitycsr.nbm-intl.com/public/api/survey/');
    fetchData('https://infinitycsr.nbm-intl.com/public/api/training/');
    fetchData('https://infinitycsr.nbm-intl.com/public/api/happiness/');
  }

  const handleRefresh = () => {
    setRefresh(true);
    recents();
    setRefresh(false);
  }
  useEffect(() => {
    recents();
  }, [a.reRender]);
  
  useEffect(() => {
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
      console.log('Recents');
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
    <View style={{marginHorizontal: 8}}>
      <View style={styles.noticeContainer}>
        {
          data.length == 0 ? (
            <View style={styles.noDataContainer}>
              <Text style={styles.noDataText}>{t("noData")}</Text>
            </View>
          ) : (
            <View>
              <FlatList
                data={data}
                keyExtractor={(item) => item.id}
                renderItem={({item})=>(<Notice item = {item}/>)}
                refreshing={refresh}
                onRefresh={handleRefresh}
              />
            </View>
          )
        }
      </View>
    </View>
  )
}

export default Recents

const styles = StyleSheet.create({
    text:{
        fontWeight: "bold",
        fontSize: 16,
        marginTop: 5,
        marginBottom: 7,
    },
    noticeContainer:{
      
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

