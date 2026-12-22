import React from 'react';
import { StyleSheet, View } from 'react-native';
import { AppText } from './AppText';
import { colors, radius, spacing, lazyStyles } from '../../theme';

/** A count bubble (99+ when large). Renders nothing for 0. */
export function Badge({ count }: { count: number }) {
  if (count <= 0) {
    return null;
  }
  return (
    <View
      style={styles.badge}
      accessibilityElementsHidden
      importantForAccessibility="no"
    >
      <AppText
        variant="caption"
        color={colors.onPrimary}
        style={styles.badgeText}
      >
        {count > 99 ? '99+' : String(count)}
      </AppText>
    </View>
  );
}

/** A small "New" pill for unread items. */
export function NewChip({ label }: { label: string }) {
  return (
    <View style={styles.chip}>
      <AppText variant="caption" color={colors.accent} style={styles.chipText}>
        {label}
      </AppText>
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    badge: {
      minWidth: 24,
      height: 24,
      paddingHorizontal: 6,
      borderRadius: radius.pill,
      backgroundColor: colors.accent,
      alignItems: 'center',
      justifyContent: 'center',
    },
    badgeText: { fontWeight: '700' },
    chip: {
      paddingHorizontal: spacing.sm,
      paddingVertical: 2,
      borderRadius: radius.pill,
      backgroundColor: colors.accentSoft,
    },
    chipText: { fontWeight: '700' },
  }),
);
