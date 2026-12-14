import { StyleSheet, Text, View, Image, Pressable} from 'react-native'
import React, { useEffect, useState } from 'react'
import { useNavigation } from '@react-navigation/native';

const Tip = (props : any) => {
    const navigation = useNavigation();
    const urlPref = 'https://respect.nbm-intl.com/images/';
    const [count, setCount] = useState(0);
    useEffect(()=>{
        setCount(props.item.cnt);
    }, [])
    const handleClick = () => {
        setCount(1)
        navigation.navigate("ViewTipScreen", props.item);
    }
    if(props.catID == props.item.categoryId || props.catID == 6){
        return (
            <Pressable style={styles.body} onPress={handleClick}>
                <View style={(count == 0)?styles.div:styles.div2}>
                    <View>
                        <Image style={styles.img} source={{uri : urlPref + props.item.imageUrl}} />
                    </View>
                    <View style={styles.titles}>
                        <Text style={styles.title}>
                            {props.item.title}
                        </Text>
                        <Text style={styles.desc}>
                        {
                            props.item.description.length > 30
                            ? props.item.description.substring(0, 30) + '...'
                            : props.item.description
                        }
                        </Text>
                        <View style={styles.unreadCont}> 
                            <Text style={styles.date}>
                                {props.item.date}
                            </Text>
                            {count == 0 && <View style={styles.unread}></View>}
                        </View>
                    </View>
                </View>
            </Pressable>
        )
    }
}

export default Tip

const styles = StyleSheet.create({
    div:{
        height: 70,
        width: '98%',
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
    },
    div2:{
        height: 70,
        width: '98%',
        display: 'flex',
        flexDirection: 'row',
        marginVertical: 2,
        marginHorizontal: 10,
        backgroundColor: ' #f5f5f5 ',
        borderRadius: 15,
        elevation: 3, 
        shadowColor: '#000', 
        shadowOpacity: 0.1,
        shadowRadius: 3.5,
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
        backgroundColor: ' #f5f5f5 ',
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
        flex: 2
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
    }
})