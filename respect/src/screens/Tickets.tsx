import { ActivityIndicator, FlatList, Image, ImageBackground, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native'
import React, { useCallback, useEffect, useState } from 'react'
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import axios from 'axios';
import AllTickets from '../components/AllTickets';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useTranslation } from 'react-i18next';

const Tickets = () => {
  const navigation = useNavigation();
  const [data, setData] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [refresh, setRefresh] = useState(false)
  const {t} = useTranslation();

  const loadData = useCallback(async () => {
    try {
      const value = await AsyncStorage.getItem('user');
      const user = JSON.parse(value);
      
      const response = await axios.get('https://infinitycsr.nbm-intl.com/public/api/tickets/' + user.id);
      let temp = response.data;
      temp.reverse();
      setData(temp);
      setLoading(false);
    } catch (err) {
      setError(err);
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadData();
  }, [loadData]);

  useFocusEffect(
    useCallback(() => {
      loadData();
    }, [loadData])
  );

  const handleRefresh = () => {
    setRefresh(true);
    loadData();
    setRefresh(false);
  }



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
    <View>  
      {data.length === 0 ? 
       <View style={styles.container}>
          <View style={styles.body}>
              <Pressable
                style={styles.addImage}
                onPress={()=>navigation.navigate('createTicket')}
              >
                {/* <MIcon style={styles.btn} name='add-card' size={140}/> */}
                <Image 
                    source={require('../assets/images/AddGreivance.jpg')} 
                    style={styles.menuIcon}
                /> 
              </Pressable>
              <Text style={styles.txt}>{t("logGriv")}</Text>
          </View>
        </View>
        :
        <ScrollView >
          <View style={styles.container2}>
            <View style={styles.body}>
                <Pressable
                  style={styles.addImage}
                  onPress={()=>navigation.navigate('createTicket')}
                >
                  {/* <MIcon style={styles.btn} name='add-card' size={140}/> */}
                  <Image 
                      source={require('../assets/images/AddGreivance.jpg')} 
                      style={styles.menuIcon}
                  /> 
                </Pressable>
                <Text style={styles.txt}>{t("logGriv")}</Text>
            </View>
          </View>
          <ScrollView>
            <FlatList
              data={data}
              keyExtractor={(item) => item.id}
              renderItem={({item})=>(<AllTickets item = {item}/>)}
              refreshing={refresh}
              onRefresh={handleRefresh}
            />
          </ScrollView>
        </ScrollView>
      }
    </View>
    </ImageBackground>
  )
}

export default Tickets

const styles = StyleSheet.create({
  body:{
    width: '95%',
    height: 150,
    display: 'flex',
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: '#f5f5f5',
    borderRadius: 15,
    padding: 10,
    elevation: 3, 
    shadowColor: '#000', 
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
    marginBottom: 5,
    marginTop: 10,
  },
  btn:{
    color: '#0333f5',    
  },
  txt:{
    color: 'black',    
    fontWeight: 'bold'
  },
  container:{
    height: '100%',
    width: '100%',
    display: 'flex',
    justifyContent: 'center',
    alignItems: 'center',
  },
  background: {
    height: '100%',
    width: '100%',
    resizeMode: 'cover',
  },
  menuIcon:{
    height: 65,
    width: 65,
    marginBottom: 10
  },
  container2:{
    width: '100%',
    display: 'flex',
    justifyContent: 'center',
    alignItems: 'center',
    
  }
})