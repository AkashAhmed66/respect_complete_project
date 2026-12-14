import {
  StyleSheet,
  Text,
  View,
  Image,
  FlatList,
  Dimensions,
  Pressable,
} from 'react-native';
import React, {useContext, useEffect, useState} from 'react';
import {useNavigation} from '@react-navigation/native';
import {useTranslation} from 'react-i18next';
import messaging from '@react-native-firebase/messaging';
import AsyncStorage from '@react-native-async-storage/async-storage';
import ChangeProfileContext from '../context/ChangeProfileContext';

const cardData = [
  {
    id: 1,
    name: 'Notice',
    image: require('../assets/images/Announcement.jpg'),
    bgColor: '#c04525',
    location: 'Notice',
  },
  {
    id: 2,
    name: 'Tips',
    image: require('../assets/images/lamp.jpg'),
    bgColor: '#00bf63',
    location: 'Tips',
  },
  {
    id: 3,
    name: 'Training',
    image: require('../assets/images/presentation.jpg'),
    bgColor: '#0240b8',
    location: 'trainings',
  },
  {
    id: 4,
    name: 'Grievances',
    image: require('../assets/images/alert1.jpg'),
    bgColor: '#ff3131',
    location: 'Grievances',
  },
  {
    id: 5,
    name: 'QuizLearn',
    image: require('../assets/images/quiz141.jpg'),
    bgColor: '#e99800',
    location: 'survey',
  },
  {
    id: 6,
    name: 'survey',
    image: require('../assets/images/rate.jpg'),
    bgColor: '#00adb5',
    location: 'happySurvey',
  },
];

const sleep = (ms: number) => new Promise(resolve => setTimeout(resolve, ms));

const Services = () => {
  const a = useContext(ChangeProfileContext);

  const navigation = useNavigation();
  const {t} = useTranslation();
  const [home, setHome] = useState(0);
  const [notice, setNotice] = useState(0);
  const [tips, settips] = useState(0);
  const [ticket, setTicket] = useState(0);
  const [more, setMore] = useState(0);
  const [train, setTrain] = useState(0);
  const [survey, setSurvey] = useState(0);
  const [happy, setHappy] = useState(0);

  const clearBadge = (item: {
    id: number;
    name: string;
    image: any;
    bgColor: string;
    location: string;
  }) => {
    if (item.id == 1) setNotice(0);
    if (item.id == 2) settips(0);
    if (item.id == 3) setTrain(0);
    if (item.id == 4) setTicket(0);
    if (item.id == 5) setSurvey(0);
    if (item.id == 6) setHappy(0);
    navigation.navigate(item.location);
  };
  useEffect(() => {
    a.updateCounter();
  }, []);

  messaging().onMessage(async remoteMessage => {
    a.updateCounter();
    
  });
  messaging().onNotificationOpenedApp(remoteMessage => {
    if (remoteMessage) {
      a.updateCounter();
      
    }
  });
  messaging().setBackgroundMessageHandler(async remoteMessage => {
    console.log('Services');
    a.updateCounter();
    
  });
  messaging()
    .getInitialNotification()
    .then(remoteMessage => {
      if (remoteMessage) {
        a.updateCounter();
        
      }
    });

  const renderCard = ({
    item,
  }: {
    item: {
      id: number;
      name: string;
      image: any;
      bgColor: string;
      location: string;
    };
  }) => (
    <Pressable
      onPress={() => clearBadge(item)}
      style={[styles.card, {backgroundColor: item.bgColor}]}>
      {/* Conditional Badge */}
      <View style={styles.badgeContainer}>
        {item.id === 1 && a.noticeCount > 0 && (
          <Text style={styles.badgeText}>{a.noticeCount}</Text>
        )}
        {item.id === 2 && a.tipsCount > 0 && (
          <Text style={styles.badgeText}>{a.tipsCount}</Text>
        )}
        {item.id === 3 && a.trainingCount > 0 && (
          <Text style={styles.badgeText}>{a.trainingCount}</Text>
        )}
        {item.id === 4 && a.ticketCount > 0 && (
          <Text style={styles.badgeText}>{a.ticketCount}</Text>
        )}
        {item.id === 5 && a.quizCount > 0 && (
          <Text style={styles.badgeText}>{a.quizCount}</Text>
        )}
        {item.id === 6 && a.surveyCount > 0 && (
          <Text style={styles.badgeText}>{a.surveyCount}</Text>
        )}
      </View>
      <View style={styles.imageCont}>
        <Image source={item.image} style={styles.cardImage} />
      </View>
      <Text style={styles.cardText}>{t(item.name)}</Text>
    </Pressable>
  );

  return (
    <View style={styles.container}>
      <FlatList
        data={cardData}
        renderItem={renderCard}
        keyExtractor={item => item.id.toString()}
        numColumns={2}
        contentContainerStyle={styles.cardContainer}
      />
    </View>
  );
};

export default Services;

const styles = StyleSheet.create({
  container: {
    flex: 1,
    paddingHorizontal: 16,
    marginTop: 30,
  },
  cardContainer: {
    justifyContent: 'center',
    alignItems: 'center',
  },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#ffffff',
    borderRadius: 8,
    padding: 10,
    margin: 10,
    height: 85,
    width: Dimensions.get('window').width / 2.5,
    elevation: 4, // Shadow for Android
    shadowColor: '#000',
    shadowOffset: {width: 0, height: 1},
    shadowOpacity: 0.3,
    shadowRadius: 2,
  },
  imageCont: {
    width: 55,
    height: 55,
    backgroundColor: 'white',
    display: 'flex',
    justifyContent: 'center',
    alignItems: 'center',
    borderRadius: 5,
  },
  cardImage: {
    width: 50,
    height: 50,
  },
  cardText: {
    fontSize: 16,
    fontWeight: 'bold',
    color: 'white',
    width: 90,
    padding: 5,
  },
  badgeContainer: {
    position: 'absolute',
    top: -10,
    right: -10,
    borderRadius: 12,
    paddingHorizontal: 6,
    paddingVertical: 2,
    zIndex: 1,
  },
  badgeText: {
    color: 'white',
    fontSize: 12,
    fontWeight: 'bold',
    backgroundColor: 'red',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 12,
  },
});
