import { StyleSheet, Text, View } from 'react-native'
import React, { useMemo, useState } from 'react'
import { RadioGroup } from 'react-native-radio-buttons-group';

const HappyButton = (props) => {
    const [selectedId, setSelectedId] = useState();
    props.dataFromChild(selectedId);
  
    const radioButtons = useMemo(() => ([
      {
          id: '1', // acts as primary key, should be unique and non-empty string
          label: props.item.option1,
          value: props.item.option1
      },
      {
          id: '2',
          label: props.item.option2,
          value: props.item.option2
      },
      props.item.option3 && (
      {
        id: '3',
        label: props.item.option3,
        value: props.item.option3
      }),
      props.item.option4 && ({
        id: '4',
        label: props.item.option4,
        value: props.item.option4
      }),
      props.item.option5 && ({
        id: '5',
        label: props.item.option5,
        value: props.item.option5
      })
    ]), []);
  
    return (
        <View>
          <RadioGroup 
              radioButtons={radioButtons} 
              onPress={setSelectedId}
              selectedId={selectedId}
              containerStyle={styles.btn}
              labelStyle={{ color: 'black' }}
          />
        </View>
    );
}

export default HappyButton

const styles = StyleSheet.create({
    btn:{
        alignItems:'flex-start'
      }
})