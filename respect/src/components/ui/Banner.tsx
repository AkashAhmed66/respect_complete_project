import React from 'react';
import { StyleSheet, View } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText } from './AppText';
import { colors, radius, spacing, lazyStyles } from '../../theme';

type Kind = 'error' | 'success' | 'info' | 'warning';

const LOOK = lazyStyles(
  (): Record<Kind, { bg: string; fg: string; icon: string }> => ({
    error: { bg: colors.dangerSoft, fg: colors.danger, icon: 'alert-circle' },
    success: {
      bg: colors.successSoft,
      fg: colors.success,
      icon: 'check-circle',
    },
    info: { bg: colors.primarySoft, fg: colors.primary, icon: 'information' },
    warning: { bg: colors.warningSoft, fg: colors.warning, icon: 'alert' },
  }),
);

/** An inline message with an icon, so meaning never depends on colour alone. */
export function Banner({
  kind = 'info',
  message,
}: {
  kind?: Kind;
  message: string;
}) {
  const look = LOOK[kind];
  return (
    <View
      accessibilityRole={kind === 'error' ? 'alert' : undefined}
      accessibilityLiveRegion="polite"
      style={[styles.box, { backgroundColor: look.bg }]}
    >
      <Icon name={look.icon} size={22} color={look.fg} />
      <AppText variant="label" color={look.fg} style={styles.text}>
        {message}
      </AppText>
    </View>
  );
}

const styles = StyleSheet.create({
  box: {
    flexDirection: 'row',
    alignItems: 'center',
    padding: spacing.md,
    borderRadius: radius.md,
  },
  text: { flex: 1, marginStart: spacing.sm },
});
