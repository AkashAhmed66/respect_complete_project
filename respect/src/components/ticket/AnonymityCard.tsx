import React from 'react';
import { StyleSheet, Switch, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { AppText, IconBadge } from '../ui';
import { colors, radius, spacing, lazyStyles } from '../../theme';

interface Props {
  value: boolean;
  disabled: boolean;
  onChange: (value: boolean) => void;
}

/** The privacy choice, stated in plain words and impossible to miss. */
export default function AnonymityCard({ value, disabled, onChange }: Props) {
  const { t } = useTranslation();
  return (
    <View style={[styles.card, value && styles.cardOn]}>
      <View style={styles.top}>
        <IconBadge name="shield-account" color={colors.accent} solid={false} />
        <AppText variant="heading" style={styles.title}>
          {t('ticketHideName')}
        </AppText>
        <Switch
          value={value}
          onValueChange={onChange}
          disabled={disabled}
          accessibilityLabel={t('ticketHideName')}
          trackColor={{ false: colors.border, true: colors.accent }}
          thumbColor={colors.white}
        />
      </View>
      <AppText color={colors.textMuted}>{t('ticketHideNameHint')}</AppText>
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    card: {
      gap: spacing.md,
      padding: spacing.lg,
      backgroundColor: colors.surface,
      borderRadius: radius.lg,
      borderWidth: 1.5,
      borderColor: colors.border,
    },
    cardOn: { borderColor: colors.accent, backgroundColor: colors.accentSoft },
    top: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
    title: { flex: 1 },
  }),
);
