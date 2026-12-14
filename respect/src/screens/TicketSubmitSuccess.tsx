import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { ScreenBackground } from '../components/ui';
import type { TicketStackParamList } from '../navigation/types';
import { colors, fontSize, radius, spacing } from '../theme';

export default function TicketSubmitSuccess() {
  const { t } = useTranslation();
  const navigation =
    useNavigation<NativeStackNavigationProp<TicketStackParamList>>();
  return (
    <ScreenBackground>
      <View style={styles.body}>
        <Text style={styles.message} accessibilityRole="header">
          {t('ticketSubmit')}
        </Text>
        <Pressable
          accessibilityRole="button"
          accessibilityLabel={t('ok')}
          style={styles.button}
          onPress={() => navigation.navigate('ticket')}
        >
          <Text style={styles.buttonText}>{t('ok')}</Text>
        </Pressable>
      </View>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  body: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: spacing.xl,
  },
  message: {
    fontSize: fontSize.heading,
    color: colors.text,
    textAlign: 'center',
  },
  button: {
    minWidth: '70%',
    minHeight: 48,
    marginVertical: spacing.xl,
    backgroundColor: colors.primary,
    paddingHorizontal: spacing.xl,
    borderRadius: radius.pill,
    alignItems: 'center',
    justifyContent: 'center',
  },
  buttonText: {
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
});
