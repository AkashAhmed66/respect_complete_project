import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText } from '../ui';
import { colors, radius, spacing } from '../../theme';

export function statusLook(status: string) {
  return status === 'closed'
    ? { icon: 'check-circle', color: colors.success, soft: colors.successSoft }
    : {
        icon: 'progress-clock',
        color: colors.primary,
        soft: colors.primarySoft,
      };
}

/** Status as icon + word on a soft tint; the word stays in ink colour so it always reads well. */
export default function StatusChip({ status }: { status: string }) {
  const { t } = useTranslation();
  const look = statusLook(status);
  return (
    <View style={[styles.chip, { backgroundColor: look.soft }]}>
      <Icon name={look.icon} size={14} color={look.color} />
      <AppText variant="caption" style={styles.text}>
        {status === 'closed' ? t('ticketStatusClosed') : t('ticketStatusOpen')}
      </AppText>
    </View>
  );
}

const styles = StyleSheet.create({
  chip: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    gap: spacing.xs,
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    borderRadius: radius.pill,
  },
  text: { fontWeight: '600' },
});
