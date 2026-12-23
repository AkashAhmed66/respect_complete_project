import React from 'react';
import { StyleSheet, View } from 'react-native';
import { AppText } from './AppText';
import { PressableScale } from './PressableScale';
import { StitchLine } from './StitchLine';
import { colors, spacing } from '../../theme';

/** A section heading followed by the running stitch. */
export function SectionTitle({
  title,
  color = colors.border,
  actionLabel,
  onAction,
}: {
  title: string;
  color?: string;
  /** A link at the end of the heading, e.g. "See all". */
  actionLabel?: string;
  onAction?: () => void;
}) {
  return (
    <View style={styles.wrap}>
      <View style={styles.row}>
        <AppText
          variant="heading"
          accessibilityRole="header"
          style={styles.title}
        >
          {title}
        </AppText>
        {actionLabel && onAction ? (
          <PressableScale
            accessibilityRole="button"
            accessibilityLabel={`${actionLabel}: ${title}`}
            onPress={onAction}
            hitSlop={8}
          >
            <AppText variant="label" color={colors.primary}>
              {actionLabel}
            </AppText>
          </PressableScale>
        ) : null}
      </View>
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
  row: { flexDirection: 'row', alignItems: 'center', gap: spacing.md },
  title: { flex: 1 },
  line: { marginTop: spacing.sm },
});
