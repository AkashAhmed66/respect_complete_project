import React, { useEffect, useRef } from 'react';
import { Animated, StyleSheet, View } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { useReducedMotion } from '../../hooks/useReducedMotion';
import { colors } from '../../theme';
import { haptics } from '../../utils/haptics';

/** The app's one celebratory moment: a check that springs in, with a thread ring around it. */
export function SuccessMark({
  color = colors.success,
  size = 112,
}: {
  color?: string;
  size?: number;
}) {
  const scale = useRef(new Animated.Value(0.4)).current;
  const reduced = useReducedMotion();

  useEffect(() => {
    haptics.success();
    if (reduced) {
      scale.setValue(1);
      return;
    }
    Animated.spring(scale, {
      toValue: 1,
      useNativeDriver: true,
      friction: 5,
      tension: 90,
    }).start();
  }, [reduced, scale]);

  return (
    <View
      accessibilityElementsHidden
      importantForAccessibility="no-hide-descendants"
      style={[
        styles.ring,
        {
          width: size + 24,
          height: size + 24,
          borderRadius: (size + 24) / 2,
          borderColor: color,
        },
      ]}
    >
      <Animated.View
        style={[
          styles.disc,
          {
            width: size,
            height: size,
            borderRadius: size / 2,
            backgroundColor: color,
            transform: [{ scale }],
          },
        ]}
      >
        <Icon name="check-bold" size={size * 0.55} color="#FFFFFF" />
      </Animated.View>
    </View>
  );
}

const styles = StyleSheet.create({
  ring: {
    borderWidth: 2,
    borderStyle: 'dashed',
    alignItems: 'center',
    justifyContent: 'center',
  },
  disc: { alignItems: 'center', justifyContent: 'center' },
});
