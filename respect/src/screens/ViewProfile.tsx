import AsyncStorage from '@react-native-async-storage/async-storage';
import React, { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { View, Image, Text, StyleSheet, ScrollView, TouchableOpacity, Modal, Pressable, ImageBackground } from 'react-native';
import EIcon from 'react-native-vector-icons/Entypo';
import style from '../assets/css/style';
import { useNavigation } from '@react-navigation/native';
import ImageViewing from "react-native-image-viewing";

const ViewProfile = () => {
  const [user, setUser] = useState({});
  const [modalVisible, setModalVisible] = useState(false);
  const urlPref = 'https://infinitycsr.nbm-intl.com/public/images/';
  const {t} = useTranslation();
  const navigation = useNavigation();
  const [isImageViewerVisible, setImageViewerVisible] = useState(false);

  useEffect(()=>{
    const fetch = async () => {
        const value = await AsyncStorage.getItem('user');
        const User = (value) ? JSON.parse(value) : null;
        setUser(User);
    }
    fetch();
  }, []);

  return (
    <ImageBackground 
        source={require('../assets/images/background-image.jpg')} // Replace with your image path
        style={style.background}
      >
      {/* Profile Header */}
      <Modal
            animationType="fade"
            transparent={true}
            visible={modalVisible}
            onRequestClose={() => setModalVisible(false)}
        >
            <View style={style.modalBackground}>
            <View style={style.modalContent}>
                <Image
                    source={{ uri : urlPref + user.imageUrl }}
                    style={style.largeImage}
                    resizeMode="contain"
                />
                <EIcon onPress={() => setModalVisible(false)} style={{color:'black', position: 'absolute', left:-2}} name='cross' size = {38}/>
            </View>
            </View>
        </Modal>
      <View style={style.header}>
        <Pressable onPress={()=>setImageViewerVisible(true)}>
            <Image source={{ uri : urlPref + user.imageUrl }} style={style.profileImage} />
            <Pressable onPress={()=>navigation.navigate('changeProfile')} style={styles.bottomProfileImageContainer}>
              <Image source={require('../assets/images/add-photo.jpg')}  style={styles.bottomProfileImage} />
            </Pressable>
        </Pressable>
        <ImageViewing
          images={[{ uri : urlPref + user.imageUrl }]}
          imageIndex={0}
          visible={isImageViewerVisible}
          onRequestClose={() => setImageViewerVisible(false)}
        />
        <Text style={style.name}>{user.name}</Text>
        <Text style={style.designation}>{user.designation}</Text>
      </View>

      {/* User Information */}
      <View style={style.infoContainer}>
        <InfoRow label={t('email')} value={user.email} />
        <InfoRow label={t('Phone')} value={user.phone} />
        <InfoRow label={t('factoryName')} value={user.factory_name} />
        <InfoRow label={t('department')} value={user.department} />
        <InfoRow label={t('gender')} value={user.gender} />
        <InfoRow label={t('companyId')} value={user.companyId} />
      </View>
    </ImageBackground>
  );
};
const InfoRow = ({ label, value }) => (
<View style={style.infoRow}>
    <Text style={style.label}>{label}:</Text>
    <Text style={style.value}>{value}</Text>
</View>
);
export default ViewProfile;

const styles = StyleSheet.create({
  bottomProfileImage:{
    height: '95%',
    width: '95%',
    borderRadius: 50
  },
  bottomProfileImageContainer:{
    height: 35,
    width: 35,
    backgroundColor: 'white',
    position: 'relative',
    bottom: 45,
    left: 65,
    borderRadius: 50,
    borderWidth: 2,

  },

})
