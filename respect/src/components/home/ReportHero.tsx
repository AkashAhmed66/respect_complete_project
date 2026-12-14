import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { useTranslation } from 'react-i18next';
import { AppText, Button } from '../ui';
import { colors, radius, shadow, spacing } from '../../theme';
import type { ServiceNavigation } from './serviceTiles';

const BAR_WIDTH = 6;

/** The hero call-to-action: the most important thing a worker can do here. */
export function ReportHero() {
  const { t } = useTranslation();
  const tabs = useNavigation<ServiceNavigation['tabs']>();

  return (
    <View style={styles.card}>
      <AppText variant="title">{t('somethingWrong')}</AppText>
      <AppText variant="body" color={colors.textMuted} style={styles.hint}>
        {t('stayAnonymous')}
      </AppText>
      <Button
        variant="danger"
        icon="message-alert"
        title={t('tellUsProblem')}
        onPress={() => tabs.navigate('Grievances', { screen: 'createTicket' })}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  card: {
    marginHorizontal: spacing.lg,
    marginTop: spacing.lg,
    padding: spacing.lg,
    borderRadius: radius.xl,
    borderStartWidth: BAR_WIDTH,
    borderStartColor: colors.accent,
    backgroundColor: colors.surface,
    ...shadow.raised,
  },
  hint: { marginTop: spacing.xs, marginBottom: spacing.lg },
});
