import React from 'react';
import { StyleSheet, View } from 'react-native';
import { colors, radius } from '../../theme';

interface Props {
  /** 1-based current step. */
  step: number;
  total: number;
  color?: string;
}

/** Progress as thread: finished steps are solid, the rest are still dashed outlines. */
export function StitchProgress({ step, total, color = colors.primary }: Props) {
  return (
    <View
      style={styles.row}
      accessible
      accessibilityRole="progressbar"
      accessibilityValue={{ min: 0, max: total, now: Math.min(step, total) }}
    >
      {Array.from({ length: total }, (_, index) => {
        const done = index < step;
        return (
          <View
            key={index}
            style={[
              styles.segment,
              done
                ? { backgroundColor: color, borderColor: color }
                : { borderColor: colors.border },
            ]}
          />
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  row: { flexDirection: 'row', gap: 6 },
  segment: {
    flex: 1,
    height: 8,
    borderRadius: radius.pill,
    borderWidth: 1.5,
    borderStyle: 'dashed',
  },
});
