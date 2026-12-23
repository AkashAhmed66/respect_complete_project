import React from 'react';
import {
  ImageBackground,
  StyleSheet,
  View,
  type StyleProp,
  type ViewStyle,
} from 'react-native';
import { colors, lazyStyles, getColorScheme } from '../../theme';

const brandImage = require('../../assets/images/background-image.jpg');

interface Props {
  children: React.ReactNode;
  style?: StyleProp<ViewStyle>;
  /** `plain` (default) is the calm mint canvas; `brand` keeps the soft landscape for welcome-type screens. */
  variant?: 'plain' | 'brand';
}

/** The app's standard full-screen backdrop. */
export function ScreenBackground({
  children,
  style,
  variant = 'plain',
}: Props) {
  if (variant === 'brand') {
    return (
      <ImageBackground
        source={brandImage}
        style={[styles.fill, style]}
        resizeMode="cover"
      >
        {/* The landscape is light; at night it sits under a dark veil so text on it stays readable. */}
        {getColorScheme() === 'dark' ? (
          <View style={styles.veil} pointerEvents="none" />
        ) : null}
        {children}
      </ImageBackground>
    );
  }
  return <View style={[styles.fill, styles.plain, style]}>{children}</View>;
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    fill: { flex: 1, width: '100%' },
    plain: { backgroundColor: colors.canvas },
    veil: {
      ...StyleSheet.absoluteFillObject,
      backgroundColor: colors.canvas,
      opacity: 0.88,
    },
  }),
);
