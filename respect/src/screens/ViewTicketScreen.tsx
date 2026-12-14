import {
  Image,
  ImageBackground,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import React, {useContext, useEffect, useState} from 'react';
import axios from 'axios';
import UserResponse from '../components/UserResponse';
import AdminResponse from '../components/AdminResponse';
import MIcon from 'react-native-vector-icons/MaterialIcons';
import {useTranslation} from 'react-i18next';
import ImageViewing from 'react-native-image-viewing';
import messaging from '@react-native-firebase/messaging';
import ChangeProfileContext from '../context/ChangeProfileContext';

const ViewTicketScreen = ({route}) => {
  const urlPref = 'https://infinitycsr.nbm-intl.com/public/';
  const [responses, setResponses] = useState([]);
  const [reply, setReply] = useState('');
  const [reRender, setReRender] = useState(true);
  const {t} = useTranslation();
  const [isImageViewerVisible, setImageViewerVisible] = useState(false);
  const a = useContext(ChangeProfileContext);
  
  const handleSubmit = async () => {
    try {
      const url =
        'https://infinitycsr.nbm-intl.com/public/api/ticket-responses';
      const postData = {
        response: reply,
        ticket_id: route.params.id,
      };
      const response = await axios.post(url, postData);
      setReply('');
      setReRender(!reRender);
    } catch (error) {
      console.log(error);
    }
  };
  useEffect(() => {
    const fetchData = async () => {
      try {
        const url =
          'https://infinitycsr.nbm-intl.com/public/api/ticket-responses/' +
          route.params.id;
        const response = await axios.get(url);
        setResponses(response.data);
      } catch (err) {
        console.log(err);
      }
    };
    fetchData();
  }, [reRender]);

  messaging().onMessage(async remoteMessage => {
    a.updateCounter();
    
  });
  messaging().onNotificationOpenedApp(remoteMessage => {
    if (remoteMessage) {
      setReRender(!reRender);
      a.updateCounter();
      
    }
  });
  messaging().setBackgroundMessageHandler(async remoteMessage => {
    console.log('ticketScreen');
    setReRender(!reRender);
    a.updateCounter();
    
  });
  messaging()
    .getInitialNotification()
    .then(remoteMessage => {
      a.updateCounter();
      
      if (remoteMessage) {
        setReRender(!reRender);
      }
    });
  return (
    <ImageBackground
      source={require('../assets/images/background-image.jpg')} // Replace with your image path
      style={styles.background}>
      <ScrollView style={{margin: 8}} keyboardShouldPersistTaps="handled">
        <View style={styles.ticket}>
          <TouchableOpacity onPress={() => setImageViewerVisible(true)}>
            <Image
              style={styles.img}
              source={{uri: urlPref + route.params.imageUrl}}
            />
          </TouchableOpacity>
          <Text style={styles.ticketNumber}>Ticket Number: {route.params.ticket_number}</Text>

          {/* Image Viewer Modal */}
          <ImageViewing
            images={[{uri: urlPref + route.params.imageUrl}]}
            imageIndex={0}
            visible={isImageViewerVisible}
            onRequestClose={() => setImageViewerVisible(false)}
          />
          <View style={styles.body}>
            <Text style={styles.title}>{route.params.title}</Text>
          </View>
          <Text style={styles.detail}>{route.params.details}</Text>
        </View>
        <View style={styles.responses}>
          <Text style={styles.responseText}> {t('response')} </Text>
          {responses.map((response, index) =>
            response.from == 'user' ? (
              <UserResponse response={response} />
            ) : (
              <AdminResponse response={response} index={index} />
            ),
          )}
          {route.params.status == 'open' ? (
            <View style={styles.reply}>
              <TextInput
                placeholder={t('response')}
                value={reply}
                placeholderTextColor="rgba(0,0,0,0.5)"
                onChangeText={text => {
                  setReply(text);
                }}
                style={styles.titleInput}
              />
              <TouchableOpacity
                onPress={handleSubmit}
                style={styles.submitButton}>
                <Text style={styles.submitText}>
                  <MIcon name="send" size={18} />
                </Text>
              </TouchableOpacity>
            </View>
          ) : null}
        </View>
      </ScrollView>
    </ImageBackground>
  );
};

export default ViewTicketScreen;

const styles = StyleSheet.create({
  body: {
    alignItems: 'center',
    justifyContent: 'center',
  },
  ticketNumber: {
    color: 'black',
    fontSize: 14,
    fontWeight: 'bold',
    marginVertical: 2,
},
  img: {
    height: 300,
    width: '100%',
    margin: 3,
    borderRadius: 8,
  },
  title: {
    alignItems: 'center',
    justifyContent: 'center',
    color: 'black',
    fontSize: 25,
    backgroundColor: '#f5f5f5',
    width: '100%',
    borderRadius: 15,
    textAlign: 'center',
    marginBottom: 5,
    elevation: 3,
    shadowColor: '#000',
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
  },
  detail: {
    fontSize: 16,
    justifyContent: 'space-evenly',
    color: 'black',
    backgroundColor: '#f5f5f5',
    width: '100%',
    borderRadius: 15,
    elevation: 3,
    shadowColor: '#000',
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
    padding: 10,
  },
  ticket: {
    marginBottom: 5,
    borderRadius: 8,
    padding: 5,
  },
  responses: {
    backgroundColor: '#b9c7f4',
    borderRadius: 15,
    elevation: 3,
    shadowColor: '#000',
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
    padding: 8,
  },
  responseText: {
    fontSize: 20,
    fontWeight: 'bold',
    marginBottom: 3,
    position: 'relative',
    right: 5,
    padding: 5,
    color: 'black',
  },
  titleInput: {
    flex: 1, // Take up the remaining space
    padding: 5,
    borderWidth: 1,
    borderColor: 'gray',
    borderRadius: 5,
    marginRight: 5,
    backgroundColor: '#e2e9ff',
    color: 'black',
  },
  reply: {
    flexDirection: 'row',
    alignItems: 'center', // Vertically align the items
    padding: 5,
  },
  submitButton: {
    backgroundColor: '#4940db',
    paddingVertical: 10,
    paddingHorizontal: 15,
    borderRadius: 5,
  },
  submitText: {
    color: 'white',
    textAlign: 'center',
  },
  background: {
    height: '100%',
    width: '100%',
    resizeMode: 'cover',
  },
});
