import { Button, Image, Pressable, StyleSheet, Text, TextInput, View } from 'react-native'
import React from 'react'
import LinearGradient from 'react-native-linear-gradient'
import { useNavigation } from '@react-navigation/native'

const ForgetPassScreen = () => {
  const navigation = useNavigation<any>();
  return (
    <><LinearGradient colors={['#4c669f', '#3b5998', '#192f6a']}>
      <View style={styles.body}>
          <View style={styles.logocontainer}>
            <Image style={styles.logo} source={require('../assets/images/logo.jpg')} />
            <Text style={styles.text}>Worker App</Text>
          </View>
          <View style={styles.bodycontainer}>
            <View>
              <TextInput
                placeholder="Phone"
                placeholderTextColor='white'
                style={styles.titleInput} />
              <Button
                title="Submit"
                onPress={()=>navigation.navigate("home")}
              />
            </View>
          </View>
      </View>
    </LinearGradient></>
  )
}

export default ForgetPassScreen

const styles = StyleSheet.create({
    body:{
        height: '100%',
        width: '100%',
        alignItems: 'center',
      },
      titleInput:{
        height: 40,
        borderColor: 'white',
        borderBottomWidth: 1,
        marginBottom: 10,
        width: 350,
      },
      logo:{
        height: 150,
        width: 150,
        borderRadius: 70,
      },
      text:{
        fontSize: 40,
        color: 'white',
      },
      logocontainer:{
        width: '100%',
        height: 300,
        alignItems: 'center',
        paddingTop: 80,
      },
      bodycontainer:{
        marginTop: 60,
        width: '100%',
        height: 250,
        // backgroundColor: 'green',
        alignItems: 'center',
    
      },
      forget:{
        width: 350,
        textAlign: 'center',
        marginTop: 10,
        color: 'white',
      },
      email:{
        width: 350,
        textAlign: 'center',
        marginTop: 100,
        color: 'white',
      }
})