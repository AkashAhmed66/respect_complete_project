import { StyleSheet, Text, View, Image, Pressable, Modal, TouchableOpacity } from 'react-native'
import React, { useState } from 'react'
import EIcon from 'react-native-vector-icons/Entypo';
import { useTranslation } from 'react-i18next';
import ImageViewing from "react-native-image-viewing";

const Header_v2 = (props : any) => {
  const urlPref = 'https://infinitycsr.nbm-intl.com/public/images/';
  const [modalVisible, setModalVisible] = useState(false);
  const {t} = useTranslation();
  const [isImageViewerVisible, setImageViewerVisible] = useState(false);
  if(props.user == null){
    return null;
  }
  return (
    <View style={{marginHorizontal: 35, marginTop: 0, marginBottom: 8}}>
        <View style={styles.div}>
            <TouchableOpacity onPress={() => setImageViewerVisible(true)}>
              <Image style={styles.img} source={{ uri : urlPref + props.user.imageUrl }} />
            </TouchableOpacity>
            
            {/* Image Viewer Modal */}
            <ImageViewing
              images={[{ uri : urlPref + props.user.imageUrl }]}
              imageIndex={0}
              visible={isImageViewerVisible}
              onRequestClose={() => setImageViewerVisible(false)}
            />
        </View>
        <View style={styles.welcome}>
            <Text style={{color: 'black', fontWeight: 'bold', fontSize: 19}}>
                {props.user.name}
            </Text>
            <Text style={{color: 'black'}}>
                {props.user.factory_name}
            </Text>
        </View>
    </View>
  )
}

export default Header_v2

const styles = StyleSheet.create({
    div:{
        height: 200,
        flexDirection: 'row',
        alignItems: 'center',
    },
    text:{
        height: 200,
        color: 'black',
        padding: 10,
        textAlignVertical: 'center'
    },
    img:{
        height: 200,
        width: 200,
        borderRadius: 100,
        borderWidth: 3,
        borderColor: 'black',
    },
    welcome:{
        display: "flex",
        flexDirection: 'column',
        marginTop: 15,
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