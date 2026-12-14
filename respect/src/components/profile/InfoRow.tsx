import React from 'react';
import { StyleSheet, View } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText } from '../ui';
import { colors, spacing } from '../../theme';

interface Props {
  icon: string;
  label: string;
  value: string | null;
}

/** One fact about the person: icon, small muted label, then the value. */
export const InfoRow = React.memo(function InfoRowInner({
  icon,
  label,
  value,
}: Props) {
  return (
    <View
      accessible
      accessibilityLabel={`${label}, ${value || '-'}`}
      style={styles.row}
    >
      <Icon name={icon} size={24} color={colors.textMuted} />
      <View style={styles.text}>
        <AppText variant="caption" color={colors.textMuted}>
          {label}
        </AppText>
        <AppText variant="bodyStrong">{value || '-'}</AppText>
      </View>
    </View>
  );
});

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: spacing.md,
    paddingHorizontal: spacing.lg,
  },
  text: { flex: 1, marginStart: spacing.md },
});
