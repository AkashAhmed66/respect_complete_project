import React from 'react';
import { Pressable, StyleSheet } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/Entypo';
import type { TicketStackParamList } from '../navigation/types';

export default function PlusButton() {
  const navigation =
    useNavigation<NativeStackNavigationProp<TicketStackParamList>>();
  const { t } = useTranslation();
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={t('ticketNew')}
      hitSlop={8}
      style={styles.button}
      onPress={() => navigation.navigate('createTicket')}
    >
      <Icon name="plus" size={30} color="#0333f5" />
    </Pressable>
  );
}

const styles = StyleSheet.create({
  button: {
    minWidth: 44,
    minHeight: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
});
