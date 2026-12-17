import React, { useRef } from 'react';
import {
  Animated,
  Pressable,
  StyleSheet,
  type GestureResponderEvent,
  type PressableProps,
  type StyleProp,
  type ViewStyle,
} from 'react-native';
import { useReducedMotion } from '../../hooks/useReducedMotion';
import { haptics } from '../../utils/haptics';

interface Props extends Omit<PressableProps, 'style'> {
  style?: StyleProp<ViewStyle>;
  /** Short vibration on press (use for primary actions). */
  haptic?: boolean;
  scaleTo?: number;
}

/** Style keys that decide where the pressable sits in its parent; the rest is how it looks. */
const LAYOUT_KEYS = new Set([
  'margin',
  'marginTop',
  'marginBottom',
  'marginLeft',
  'marginRight',
  'marginStart',
  'marginEnd',
  'marginHorizontal',
  'marginVertical',
  'width',
  'minWidth',
  'maxWidth',
  'flex',
  'flexGrow',
  'flexShrink',
  'flexBasis',
  'alignSelf',
  'position',
  'top',
  'bottom',
  'left',
  'right',
  'start',
  'end',
  'zIndex',
]);

function splitStyle(style: StyleProp<ViewStyle>): {
  layout: ViewStyle;
  look: ViewStyle;
} {
  const flat = (StyleSheet.flatten(style) ?? {}) as Record<string, unknown>;
  const layout: Record<string, unknown> = {};
  const look: Record<string, unknown> = {};
  Object.keys(flat).forEach(key => {
    (LAYOUT_KEYS.has(key) ? layout : look)[key] = flat[key];
  });
  return { layout: layout as ViewStyle, look: look as ViewStyle };
}

/**
 * A pressable that springs down slightly when touched, so every tap visibly "lands".
 * Layout props (margins, width, flex…) apply to the outer pressable so it sizes correctly
 * inside rows and grids; visual props (background, border, padding…) apply to the animated body.
 */
export function PressableScale({
  children,
  style,
  haptic,
  scaleTo = 0.97,
  onPress,
  onPressIn,
  onPressOut,
  ...rest
}: Props) {
  const scale = useRef(new Animated.Value(1)).current;
  const reduced = useReducedMotion();
  const { layout, look } = splitStyle(style);

  const animate = (to: number) => {
    if (!reduced) {
      Animated.spring(scale, {
        toValue: to,
        useNativeDriver: true,
        speed: 40,
        bounciness: 0,
      }).start();
    }
  };

  return (
    <Pressable
      {...rest}
      style={layout}
      onPressIn={(event: GestureResponderEvent) => {
        animate(scaleTo);
        onPressIn?.(event);
      }}
      onPressOut={(event: GestureResponderEvent) => {
        animate(1);
        onPressOut?.(event);
      }}
      onPress={(event: GestureResponderEvent) => {
        if (haptic) {
          haptics.tap();
        }
        onPress?.(event);
      }}
    >
      {state => (
        <Animated.View style={[look, { transform: [{ scale }] }]}>
          {typeof children === 'function' ? children(state) : children}
        </Animated.View>
      )}
    </Pressable>
  );
}
