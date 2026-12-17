import React from 'react';
import { StyleSheet, View } from 'react-native';
import { AppText } from './AppText';
import { StitchLine } from './StitchLine';
import { colors, spacing } from '../../theme';

/** A section heading followed by the running stitch. */
export function SectionTitle({
  title,
  color = colors.border,
}: {
  title: string;
  color?: string;
}) {
  return (
    <View style={styles.wrap} accessibilityRole="header">
      <AppText variant="heading">{title}</AppText>
      <View style={styles.line}>
        <StitchLine color={color} />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: {
    paddingHorizontal: spacing.lg,
    marginTop: spacing.lg,
    marginBottom: spacing.md,
  },
  line: { marginTop: spacing.sm },
});
