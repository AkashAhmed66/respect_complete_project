import { Image, ImageBackground, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native'
import React, { useState } from 'react'
import Icon from 'react-native-vector-icons/FontAwesome6';
import { useTranslation } from 'react-i18next';

const ChooseTopic = (props: any) => {
    const [show, setShow] = useState(true);
    const [topic, setTopic] = useState('');
    const {t} = useTranslation();
    props.onChildData(show);
    props.onChildTopic(topic);

    return (
        <ImageBackground 
                    source={require('../assets/images/background-image.jpg')} // Replace with your image path
                    style={styles.background}
                    >
        <ScrollView>
            <View style={styles.header}>
                <Pressable
                style={styles.icon}
                onPress={()=>setShow(false)}
                >
                    <Icon style={{color:'black'}} name='arrow-left' size={19}/>
                </Pressable>
                <Text style={styles.headerText}>{t('Grievances')} </Text>
            </View>
            <View style={styles.body}>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("ChildLabor");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/childlabour.jpg')}/>
                    <Text style={styles.fieldText} >
                        {t("ChildLabor")}
                    </Text>
                </Pressable>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("ForcedLabor");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/forcedlabor.jpg')}/>
                    <Text style={styles.fieldText} >
                        {t("ForcedLabor")}
                    </Text>
                </Pressable>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("HarassmentAbuse");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/harassment.jpg')}/>
                    <Text style={styles.fieldText} >
                        {t("HarassmentAbuse")}
                    </Text>
                </Pressable>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("Discrimination");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/discrimination.jpg')}/>
                    <Text style={styles.fieldText} >
                        {t("Discrimination")}
                    </Text>
                </Pressable>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("WorkingHours");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/workinghours.jpg')}/>
                    <Text style={styles.fieldText} >
                        {t("WorkingHours")}
                    </Text>
                </Pressable>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("WagesBenefits");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/wagesbenefit.jpg')}/>
                    <Text style={styles.fieldText} >
                    {t("WagesBenefits")}
                    </Text>
                </Pressable>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("HealthSafety");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/healthsafety.jpg')}/>
                    <Text style={styles.fieldText} >
                    {t("HealthSafety")}
                    </Text>
                </Pressable>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("Food");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/food.jpg')}/>
                    <Text style={styles.fieldText} >
                    {t("Food")}
                    </Text>
                </Pressable>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("Dormitory");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/dorm.jpg')}/>
                    <Text style={styles.fieldText} >
                    {t("Dormitory")}
                    </Text>
                </Pressable>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("Environment");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/env.jpg')}/>
                    <Text style={styles.fieldText} >
                    {t("Environment")}
                    </Text>
                </Pressable>
                <Pressable style={styles.typeField}
                    onPress={()=>{
                        setShow(false);
                        setTopic("Others");
                    }}
                >
                    <Image style={styles.fieldImg} source={require('../assets/images/others.jpg')}/>
                    <Text style={styles.fieldText} >
                    {t("Others")}
                    </Text>
                </Pressable>
            </View>
        </ScrollView>
        </ImageBackground>
    )
}

export default ChooseTopic

const styles = StyleSheet.create({
    typeField:{
        height: 90,
        width: '95%',
        alignItems: 'center',
        backgroundColor: 'white',
        marginTop: 12,
        display: 'flex',
        flexDirection: 'row',
        elevation: 3,
        borderRadius: 15,
    },
    body:{
        alignItems: 'center',
    },
    fieldImg:{
        height: 70,
        width: 70,
        borderRadius: 50,
        marginLeft: 15,
    },
    fieldText:{
        fontSize: 17,
        marginLeft: 10,
        color: 'black'
    },
    header:{
        height: 55,
        width: '100%',
        backgroundColor: 'white',
        alignItems: 'center',
        justifyContent: 'center',
        elevation: 3,
        display: 'flex',
        flexDirection: 'row',
    },
    headerText:{
        textAlign: 'center',
        fontSize: 18,
        fontWeight: 'bold',
        color: 'black'
    },
    icon:{
        position:'absolute',
        left: 20,
        color: 'black',
    },
    background: {
        height: '100%',
        width: '100%',
        resizeMode: 'cover',
    },

})