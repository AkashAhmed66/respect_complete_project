import { StyleSheet, Text, View, Image, Pressable, Modal, TouchableOpacity } from 'react-native'
import React, { useEffect, useState } from 'react'
import EIcon from 'react-native-vector-icons/Entypo';
import { useTranslation } from 'react-i18next';
const Header = (props : any) => {
  const urlPref = 'https://infinitycsr.nbm-intl.com/public/images/';
  const [modalVisible, setModalVisible] = useState(false);
  const {t} = useTranslation();
  
  return (
    <View style={{marginHorizontal: 8, marginTop: 40, marginBottom: 8}}>
        <Modal
            animationType="fade"
            transparent={true}
            visible={modalVisible}
            onRequestClose={() => setModalVisible(false)}
        >
            <View style={styles.modalBackground}>
            <View style={styles.modalContent}>
                <Image
                    source={{ uri : urlPref + props.user.imageUrl }}
                    style={styles.largeImage}
                    resizeMode="contain"
                />
                <EIcon onPress={() => setModalVisible(false)} style={{color:'black', position: 'absolute', left:-2}} name='cross' size = {38}/>
            </View>
            </View>
        </Modal>
        <View style={styles.div}>
            <Pressable onPress={()=>setModalVisible(true)}>
                <Image style={styles.img} source={{uri : urlPref + props.user.imageUrl}} />
            </Pressable>
            <View style={styles.welcome}>
                <Text style={{color: 'black'}}>
                    {props.user.name}
                </Text>
                <Text style={{color: 'black'}}>
                    {props.user.factory_name}
                </Text>
            </View>
        </View>
    </View>
  )
}

export default Header

const styles = StyleSheet.create({
    div:{
        height: 55,
        flexDirection: 'row',
        alignItems: 'center',
    },
    text:{
        height: 55,
        color: 'black',
        padding: 10,
        textAlignVertical: 'center'
    },
    img:{
        height: 55,
        width: 55,
        borderRadius: 50,
    },
    welcome:{
        display: "flex",
        flexDirection: 'column',
        marginLeft: 10,
    },
    container: {
        flex: 1,
        justifyContent: 'center',
        alignItems: 'center',
      },
      thumbnailImage: {
        width: "100%",
        height: "100%",
        borderRadius: 10,
      },
      modalBackground: {
        flex: 1,
        justifyContent: 'center',
        alignItems: 'center',
        backgroundColor: 'rgba(0, 0, 0, 0.8)',
      },
      modalContent: {
        width: '90%',
        alignItems: 'center',
        backgroundColor: 'white',
        borderRadius: 10,
      },
      largeImage: {
        width: '100%',
        height: 400,
      },
      customButton: {
        backgroundColor: '#6200EE',
        paddingVertical: 10,
        paddingHorizontal: 20,
        borderRadius: 5,
        marginTop: 10,
      },
      buttonText: {
        color: 'white',
        fontSize: 16,
        fontWeight: 'bold',
        textAlign: 'center',
      },
})