import { Button, Image, Pressable, ScrollView, StyleSheet, Text, TextInput, TouchableOpacity, View } from 'react-native'
import React, { useState } from 'react'
import axios from 'axios';
import { useNavigation } from '@react-navigation/native';
import AsyncStorage from '@react-native-async-storage/async-storage';

const HappinessReason = ({route}) => {
  const happiness = route.params;
  const [reason, setReason] = useState('');
  const [details, setDetails] = useState('');

  const navigation = useNavigation();

  const handleSubmit = async ()=>{
    try {
      const value = await AsyncStorage.getItem('user');
      const id = (value) ? JSON.parse(value).id : null;

      const res = await axios.get('https://infinitycsr.nbm-intl.com/public/api/happiness');
      const happinessSurvey = res.data;

      const url = 'https://infinitycsr.nbm-intl.com/public/api/happinessResponse';
      const postData = {
          user_id: id,
          happiness_level: happiness,
          happiness_reason: reason,
          detail: details,
      };
      const response = await axios.post(url, postData);
      setReason("");
      setDetails("");
      navigation.pop(2);
      navigation.navigate('happyComplete');
    } catch (error) {
        console.error('Error submitting post request:', error);
    }
  }

  return (
    <ScrollView>
      <View style={styles.conteiner}>
        <Text style={styles.headText}>Reason Of My Happiness </Text>
    
        <View style={styles.images}>
          <Pressable onPress={()=>{setReason("Health")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/healthr.jpg')}/>
            <Text style={styles.bottomText}> Health </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Familly")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/familyr.jpg')}/>
            <Text style={styles.bottomText}> Familly </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Colleague")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/colleaguer.jpg')}/>
            <Text style={styles.bottomText}>Colleague </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Managers")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/managerr.jpg')}/>
            <Text style={styles.bottomText}>Managers </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Working Hours")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/timer.jpg')}/>
            <Text style={styles.bottomText}>working Hours </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Working Conditions")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/workingr.jpg')}/>
            <Text style={styles.bottomText}> working Conditions </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Food")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/foodr.jpg')}/>
            <Text style={styles.bottomText}> food </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Tasks")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/taskr.jpg')}/>
            <Text style={styles.bottomText}> Tasks </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Wages")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/wagesr.jpg')}/>
            <Text style={styles.bottomText}> Wages </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Recognition")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/clapr.jpg')}/>
            <Text style={styles.bottomText}>Recognition </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Training")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/trainingr.jpg')}/>
            <Text style={styles.bottomText}> Training </Text>
          </Pressable>
          <Pressable onPress={()=>{setReason("Career")}} style={styles.imageConteiner}>
            <Image style={styles.img} source={require('../assets/images/Reason/careerr.jpg')}/>
            <Text style={styles.bottomText}> Career </Text>
          </Pressable>
        </View>
        <TextInput
            style={styles.happinessInputStyle}
            value={reason}
            editable={false}
            placeholder="Happiness Reason"
            autoCapitalize='words'
        />

        <TextInput
            style={styles.detailInputStyle}
            value={details}
            onChangeText={setDetails}
            placeholder="Please Input Details"
        />

        <TouchableOpacity style={styles.btn}>
          <Text onPress={handleSubmit} style={{ color: 'white', textAlign: 'center' }}>Submit</Text>
        </TouchableOpacity>
      </View>
    </ScrollView>
  )

}

export default HappinessReason

const styles = StyleSheet.create({
  images:{
    display:'flex',
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'center',
  },
  img:{
    height: 70,
    width: 70,
    borderRadius: 50,
  },
  conteiner:{
    height: '100%',
    width: '100%',
    alignItems: 'center',

  },
  imageConteiner:{
    alignItems: 'center',
    margin: 12,
  },
  bottomText:{
    width: 85,
    textAlign: 'center',
  },
  headText:{
    fontWeight:'bold',
    fontSize: 20,
    marginBottom: 20,
  },
  detailInputStyle: {
    height: 100, 
    width: 350,
    borderColor: 'gray', 
    borderWidth: 1, 
    marginBottom: 10,
    marginHorizontal: 8,
    marginTop: 15,
  },
  happinessInputStyle: {
    height: 50, 
    width: 350,
    borderColor: 'gray', 
    borderWidth: 1, 
    marginBottom: 10,
    marginHorizontal: 8,
    marginTop: 15,
    color: 'black'
  },
  btn:{
    marginTop: 10, 
    marginBottom: 10,
    padding: 10, 
    backgroundColor: 'blue',
    marginHorizontal: 8,
    width: 350,
  },
})