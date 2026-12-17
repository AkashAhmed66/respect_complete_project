import React, { useState } from 'react';
import { StyleSheet, View, type LayoutChangeEvent } from 'react-native';
import { colors } from '../../theme';

interface Props {
  color?: string;
  dash?: number;
  gap?: number;
  thickness?: number;
}

/** The app's signature: a running stitch (dashed thread). Used as a divider. */
export function StitchLine({
  color = colors.border,
  dash = 8,
  gap = 6,
  thickness = 2,
}: Props) {
  const [width, setWidth] = useState(0);
  const count = width > 0 ? Math.floor((width + gap) / (dash + gap)) : 0;

  return (
    <View
      accessibilityElementsHidden
      importantForAccessibility="no-hide-descendants"
      onLayout={(event: LayoutChangeEvent) =>
        setWidth(event.nativeEvent.layout.width)
      }
      style={styles.row}
    >
      {Array.from({ length: count }, (_, index) => (
        <View
          key={index}
          style={{
            width: dash,
            height: thickness,
            borderRadius: thickness / 2,
            backgroundColor: color,
          }}
        />
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignSelf: 'stretch',
    minHeight: 2,
  },
});
