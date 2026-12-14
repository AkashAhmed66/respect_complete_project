import { StyleSheet, Text, View } from 'react-native'
import React, { useEffect, useMemo, useState } from 'react'
import { RadioGroup } from 'react-native-radio-buttons-group';
import MIcon from 'react-native-vector-icons/AntDesign';
const RadioButton = (props) => {
  const [selectedId, setSelectedId] = useState();
  const [color, setColor] = useState("black");
  if(selectedId == props.item.answer){
    props.dataFromChild(selectedId);
  }else{
    props.dataFromChild(selectedId);
  }
  useEffect(()=>{
    setColor(props.color)
  }, [props.sitch])

  const radioButtons = useMemo(() => ([
    {
        id: '1', // acts as primary key, should be unique and non-empty string
        label: `${props.item.option1}${props.item.answer == 1 && props.phase == "eval" ? " ✓" :selectedId == '1' ? color != 'black' ? (color == 'green'? " ✓" : " ✗") : "" : ""}`,
        value: props.item.option1,
        labelStyle: (props.item.answer == 1 && props.phase == "eval") ? { color: 'green', fontWeight: "bold", fontSize: 18 } :(selectedId != '1')?{ color: "black", fontWeight: "bold", fontSize: 18 }:
        { color: color, fontWeight: "bold", fontSize: 18 }
    },
    {
        id: '2',
        label: `${props.item.option2}${props.item.answer == 2 && props.phase == "eval" ? " ✓" :selectedId == '2' ? color != 'black' ? (color == 'green'? " ✓" : " ✗") : "" : ""}`,
        value: props.item.option2,
        labelStyle: (props.item.answer == 2 && props.phase == "eval") ? { color: 'green', fontWeight: "bold", fontSize: 18 } :(selectedId != '2')?{ color: "black", fontWeight: "bold", fontSize: 18 }:
        { color: color, fontWeight: "bold", fontSize: 18 }
    },
    ...(props.item.option3
      ? [{
          id: '3',
          label: `${props.item.option3}${props.item.answer == 3 && props.phase == "eval" ? " ✓" :selectedId === '3' && color !== 'black' ? (color === 'green' ? ' ✓' : ' ✗') : ''}`,
          value: props.item.option3,
          labelStyle: (props.item.answer == 3 && props.phase == "eval") ? { color: 'green', fontWeight: "bold", fontSize: 18 } :selectedId !== '3' ? { color: 'black', fontWeight: 'bold', fontSize: 18 } : { color, fontWeight: 'bold', fontSize: 18 },
        }]
      : []),
    ...(props.item.option4
      ? [{
          id: '4',
          label: `${props.item.option4}${props.item.answer == 4 && props.phase == "eval" ? " ✓" :selectedId === '4' && color !== 'black' ? (color === 'green' ? ' ✓' : ' ✗') : ''}`,
          value: props.item.option4,
          labelStyle: (props.item.answer == 4 && props.phase == "eval") ? { color: 'green', fontWeight: "bold", fontSize: 18 } :selectedId !== '4' ? { color: 'black', fontWeight: 'bold', fontSize: 18 } : { color, fontWeight: 'bold', fontSize: 18 },
        }]
      : []),
  ]), [color, props.sitch]);

  return (
      <View>
        <RadioGroup 
            radioButtons={radioButtons} 
            onPress={setSelectedId}
            selectedId={selectedId}
            containerStyle={styles.btn}
            labelStyle={{ color: props.color }} 
        />
      </View>
  );
}

export default RadioButton;

const styles = StyleSheet.create({
  btn:{
    alignItems:'flex-start',
  }
})