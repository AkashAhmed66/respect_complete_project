import React, { useEffect, useRef } from 'react';
import { Animated, StyleSheet, View, type DimensionValue } from 'react-native';
import { useReducedMotion } from '../../hooks/useReducedMotion';
import { colors, radius, spacing, lazyStyles } from '../../theme';

/** A softly pulsing placeholder block. */
export function SkeletonBlock({
  width = '100%',
  height = 16,
  round = radius.sm,
}: {
  width?: DimensionValue;
  height?: number;
  round?: number;
}) {
  const opacity = useRef(new Animated.Value(0.55)).current;
  const reduced = useReducedMotion();

  useEffect(() => {
    if (reduced) {
      return undefined;
    }
    const loop = Animated.loop(
      Animated.sequence([
        Animated.timing(opacity, {
          toValue: 1,
          duration: 700,
          useNativeDriver: true,
        }),
        Animated.timing(opacity, {
          toValue: 0.55,
          duration: 700,
          useNativeDriver: true,
        }),
      ]),
    );
    loop.start();
    return () => loop.stop();
  }, [opacity, reduced]);

  return (
    <Animated.View
      style={{
        width,
        height,
        borderRadius: round,
        backgroundColor: colors.divider,
        opacity,
      }}
    />
  );
}

/** The shape of three list rows while content loads – shows what is coming instead of a spinner. */
export function FeedSkeleton({ rows = 4 }: { rows?: number }) {
  return (
    <View
      style={styles.wrap}
      accessibilityRole="progressbar"
      accessibilityLabel="Loading"
      importantForAccessibility="yes"
    >
      {Array.from({ length: rows }, (_, index) => (
        <View key={index} style={styles.row}>
          <SkeletonBlock width={76} height={76} round={radius.md} />
          <View style={styles.lines}>
            <SkeletonBlock width="85%" height={18} />
            <SkeletonBlock width="60%" height={14} />
            <SkeletonBlock width="35%" height={12} />
          </View>
        </View>
      ))}
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    wrap: { padding: spacing.lg, gap: spacing.md },
    row: {
      flexDirection: 'row',
      gap: spacing.md,
      padding: spacing.md,
      borderRadius: radius.lg,
      backgroundColor: colors.surface,
      borderWidth: 1,
      borderColor: colors.divider,
    },
    lines: { flex: 1, justifyContent: 'center', gap: spacing.sm },
  }),
);
