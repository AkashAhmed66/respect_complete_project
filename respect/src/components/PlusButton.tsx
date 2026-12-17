import React from 'react';
import { StyleSheet } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import type { TicketStackParamList } from '../navigation/types';
import { colors, touch } from '../theme';
import { PressableScale } from './ui';

/** Header shortcut to report a problem. */
export default function PlusButton() {
  const navigation =
    useNavigation<NativeStackNavigationProp<TicketStackParamList>>();
  const { t } = useTranslation();
  return (
    <PressableScale
      accessibilityRole="button"
      accessibilityLabel={t('tellUsProblem')}
      hitSlop={8}
      style={styles.button}
      onPress={() => navigation.navigate('createTicket')}
    >
      <Icon name="plus" size={30} color={colors.accent} />
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  button: {
    minWidth: touch.min,
    minHeight: touch.min,
    alignItems: 'center',
    justifyContent: 'center',
  },
});
