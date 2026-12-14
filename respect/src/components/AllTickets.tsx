import { Image, Pressable, StyleSheet, Text, View } from 'react-native';
import React, { useEffect, useState } from 'react';
import { useNavigation } from '@react-navigation/native';
import axios from 'axios';
import { useTranslation } from 'react-i18next';

const AllTickets = (props : any) => {
  const navigation = useNavigation();
  const {t} = useTranslation();
  const urlPref = 'https://infinitycsr.nbm-intl.com/public/images/';
  let date = new Date();
  const [count, setCount] = useState(1);
  const handleClick = () => {
      navigation.navigate("ViewTicketScreen", props.item);
  };
  useEffect(() => {
    const fetch = async () => {
        const url = 'https://infinitycsr.nbm-intl.com/public/api/ticket-responses/' + props.item.id;
        const response = await axios.get(url);
        var array = response.data;
        const lastElement = array[array.length - 1];
        if(props.item.status == 'closed'){
            setCount(0);
        } else {
            if(lastElement.from == 'admin') setCount(1);
        }
    };
    fetch();
  }, []);
  return (
    <Pressable style={styles.body} onPress={handleClick}>
        <View style={(count == 0) ? styles.div : styles.div2}>
            <View>
                <Image style={styles.img} source={{ uri: urlPref + props.item.imageUrl }} />
            </View>
            <View style={styles.titles}>
                <Text style={styles.title}>
                    {props.item.title}
                </Text>
                <Text style={styles.title}>
                    {t(props.item.topic)}
                </Text>
                <View style={styles.unreadCont}>
                    <Text style={styles.date}>
                        {date.getDate()}/{date.getMonth()}/{date.getFullYear()}
                    </Text>
                    {count == 1 && <View style={styles.unread}></View>}
                </View>
            </View>
            <Text style={styles.bottomRightText}>{props.item.ticket_number}</Text>
        </View>
    </Pressable>
  );
};

export default AllTickets;

const styles = StyleSheet.create({
    div:{
        height: 70,
        width: '95%',
        display: 'flex',
        flexDirection: 'row',
        marginVertical: 2,
        marginHorizontal: 10,
        backgroundColor: '#f5f5f5',
        borderRadius: 15,
        elevation: 3,
        shadowColor: '#000',
        shadowOpacity: 0.1,
        shadowRadius: 3.5,
        position: 'relative',
    },
    div2:{
        height: 70,
        width: '95%',
        display: 'flex',
        flexDirection: 'row',
        marginVertical: 2,
        marginHorizontal: 10,
        backgroundColor: '#f5f5f5',
        borderRadius: 15,
        elevation: 3,
        shadowColor: '#000',
        shadowOpacity: 0.1,
        shadowRadius: 3.5,
        position: 'relative',
    },
    img:{
        height: 64,
        width: 90,
        margin: 3,
        borderRadius: 15,
    },
    body:{
        height: 80,
        justifyContent: 'center',
        alignItems: 'center',
        borderRadius: 20,
    },
    titles:{
        display: "flex",
        flexDirection: "column",
        marginLeft: 7,
    },
    title:{
        color: 'black',
    },
    desc:{
        color: 'black',
        flex: 2,
    },
    date:{
        color: 'black',
    },
    unread:{
        height: 10,
        width: 10,
        borderRadius: 10,
        backgroundColor: 'red',
        marginLeft: 10,
        marginTop: 6,
    },
    unreadCont:{
        display: 'flex',
        flexDirection: 'row',
    },
    bottomRightText:{
        position: 'absolute',
        bottom: 5,
        right: 5,
        color: 'black',
    },
});
