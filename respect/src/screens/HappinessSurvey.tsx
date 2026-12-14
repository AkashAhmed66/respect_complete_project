import { ActivityIndicator, Image, Pressable, SafeAreaView, StyleSheet, Text, View } from 'react-native'
import React, { useCallback, useEffect, useState } from 'react'
import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useFocusEffect, useNavigation } from '@react-navigation/native';

const HappinessSurvey = () => {
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [found, setfound] = useState({});
  const [data, setData] = useState(null);

  const Navigation = useNavigation<any>();
  const loadData = useCallback(async () => {
    try {
      const response = await axios.get('https://infinitycsr.nbm-intl.com/public/api/happiness');
      setData(response.data);
      setLoading(false);
    } catch (err) {
      setError(err);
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
  if(loading){
    return(
      <SafeAreaView style={styles.body}>
        <ActivityIndicator size="large" color="black"/>
      </SafeAreaView>
    )
  }
  
  if(Object.keys(found).length === 0){
    return(
      <View style={styles.body}>
        <Text style={styles.notfound}> No happiness survey available...</Text>
      </View>
    )
  }else{
    return (
      <View style={styles.body}>
        <Text style={styles.txt}>How did you feel at work recently?</Text>
        <View style={styles.emojiConteiner}>
          <Pressable
            onPress={()=>{
              let data = 1;
              Navigation.navigate('happinessReason', data);
             }
            } 
          >
            <Image style={styles.img} source={require('../assets/images/angry.jpg')}/>
          </Pressable>
          <Pressable
            onPress={()=>{
              let data = 2;
              Navigation.navigate('happinessReason', data);
             }
            }
          >
            <Image style={styles.img} source={require('../assets/images/moderate.jpg')}/>
          </Pressable>
          <Pressable
            onPress={()=>{
              let data = 3;
              Navigation.navigate('happinessReason', data);
             }
            } 
          >
            <Image style={styles.img} source={require('../assets/images/normal.jpg')}/>
          </Pressable>
          <Pressable
            onPress={()=>{
              let data = 4;
              Navigation.navigate('happinessReason', data);
             }
            } 
          >
            <Image style={styles.img} source={require('../assets/images/glad.jpg')}/>
          </Pressable>
          <Pressable
            onPress={()=>{
              let data = 5;
              Navigation.navigate('happinessReason', data);
             }
            } 
          >
            <Image style={styles.img} source={require('../assets/images/happy.jpg')}/>
          </Pressable>
        </View>
      </View>
    )
  }
}

export default HappinessSurvey

const styles = StyleSheet.create({
    body:{
        height: '100%',
        alignItems: 'center',
        justifyContent: 'center',
    },
    img:{
      height: 50,
      width: 50,
      borderRadius: 50,
      margin: 5,
    },
    emojiConteiner:{
      display:'flex',
      flexDirection:'row',

    },
    txt:{
      fontWeight:'bold',
      fontSize: 20,
      marginBottom: 10,
    },
    notfound:{
      alignItems: 'center',
      justifyContent: 'center',
      fontSize: 20,
      color: 'black',
  }
})