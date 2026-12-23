import React from 'react';
import { StyleSheet, View } from 'react-native';
import { colors, radius, spacing, lazyStyles } from '../../theme';

/** A flat sheet of rows separated by hairlines. */
export function MenuGroup({ children }: { children: React.ReactNode }) {
  const rows = React.Children.toArray(children);
  return (
    <View style={styles.sheet}>
      {rows.map((row, index) => (
        <View key={index} style={index > 0 ? styles.divided : undefined}>
          {row}
        </View>
      ))}
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    sheet: {
      marginHorizontal: spacing.lg,
      backgroundColor: colors.surface,
      borderRadius: radius.lg,
      borderWidth: 1,
      borderColor: colors.border,
      overflow: 'hidden',
    },
    divided: { borderTopWidth: 1, borderTopColor: colors.divider },
  }),
);
