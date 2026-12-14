import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { useTranslation } from 'react-i18next';
import { ScreenBackground } from '../components/ui';
import { colors, fontSize, radius, spacing } from '../theme';

/** Passwords are reset by the factory administrator; there is no self-service reset. */
export default function ForgetPassScreen() {
  const { t } = useTranslation();
  const navigation = useNavigation();

  return (
    <ScreenBackground>
      <View style={styles.center}>
        <Text style={styles.title}>{t('forgotPassword')}</Text>
        <Text style={styles.message}>{t('forgotPasswordContactAdmin')}</Text>
        <Pressable
          style={styles.button}
          onPress={() => navigation.goBack()}
          accessibilityRole="button"
          accessibilityLabel={t('back')}
        >
          <Text style={styles.buttonText}>{t('back')}</Text>
        </Pressable>
      </View>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  center: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: spacing.xl,
  },
  title: { fontSize: fontSize.heading, fontWeight: 'bold', color: colors.text },
  message: {
    marginTop: spacing.lg,
    fontSize: fontSize.body,
    color: colors.text,
    textAlign: 'center',
  },
  button: {
    marginTop: spacing.xl,
    minHeight: 48,
    paddingHorizontal: spacing.xl * 2,
    borderRadius: radius.pill,
    backgroundColor: colors.primary,
    alignItems: 'center',
    justifyContent: 'center',
  },
  buttonText: {
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
});
