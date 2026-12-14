import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { useTranslation } from 'react-i18next';
import { AppText, Button, IconBadge, ScreenBackground } from '../components/ui';
import { colors, spacing } from '../theme';

/** Passwords are reset by the factory administrator; there is no self-service reset. */
export default function ForgetPassScreen() {
  const { t } = useTranslation();
  const navigation = useNavigation();

  return (
    <ScreenBackground>
      <View style={styles.center}>
        <IconBadge name="account-question" color={colors.primary} size={96} />
        <AppText variant="title" align="center" style={styles.title}>
          {t('forgotPassword')}
        </AppText>
        <AppText color={colors.textMuted} align="center">
          {t('forgotPasswordContactAdmin')}
        </AppText>
        <Button
          title={t('back')}
          onPress={() => navigation.goBack()}
          icon="arrow-left"
          style={styles.button}
        />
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
  title: { marginTop: spacing.xl, marginBottom: spacing.md },
  button: { alignSelf: 'stretch', marginTop: spacing.xxl },
});
