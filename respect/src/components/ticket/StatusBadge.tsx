import React from 'react';
import { StyleSheet, Text } from 'react-native';
import { useTranslation } from 'react-i18next';
import { colors, fontSize, radius, spacing } from '../../theme';

export default function StatusBadge({ status }: { status: string }) {
  const { t } = useTranslation();
  const closed = status === 'closed';
  return (
    <Text style={[styles.badge, closed ? styles.closed : styles.open]}>
      {closed ? t('ticketStatusClosed') : t('ticketStatusOpen')}
    </Text>
  );
}

const styles = StyleSheet.create({
  badge: {
    alignSelf: 'flex-start',
    overflow: 'hidden',
    color: colors.background,
    fontSize: fontSize.caption,
    fontWeight: 'bold',
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    borderRadius: radius.pill,
  },
  open: { backgroundColor: colors.success },
  closed: { backgroundColor: colors.textMuted },
});
