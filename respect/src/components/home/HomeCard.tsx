import React from 'react';
import { StyleSheet, View, type StyleProp, type ViewStyle } from 'react-native';
import { colors, radius, spacing, lazyStyles } from '../../theme';

/** The flat bordered card every Home section sits in. */
export function HomeCard({
  children,
  style,
}: {
  children: React.ReactNode;
  style?: StyleProp<ViewStyle>;
}) {
  return <View style={[styles.card, style]}>{children}</View>;
}

export const HOME_MARGIN = spacing.lg;

const styles = lazyStyles(() =>
  StyleSheet.create({
    card: {
      marginHorizontal: HOME_MARGIN,
      padding: spacing.lg,
      gap: spacing.md,
      backgroundColor: colors.surface,
      borderRadius: radius.xl,
      borderWidth: 1,
      borderColor: colors.border,
    },
  }),
);
