import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { AppText, StitchLine } from '../ui';
import { formatWhen } from './formatDate';
import { colors, spacing } from '../../theme';

/** "Today", "Yesterday"… between a thread of stitches. */
export default function DateSeparator({ date }: { date: string }) {
  const { t, i18n } = useTranslation();
  return (
    <View style={styles.row} accessible accessibilityRole="header">
      <View style={styles.line}>
        <StitchLine />
      </View>
      <AppText variant="caption" color={colors.textMuted}>
        {formatWhen(date, t, i18n.language)}
      </AppText>
      <View style={styles.line}>
        <StitchLine />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.md,
    marginVertical: spacing.md,
  },
  line: { flex: 1 },
});
