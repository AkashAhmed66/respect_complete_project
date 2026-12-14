import React from 'react';
import {
  ImageBackground,
  StyleSheet,
  type StyleProp,
  type ViewStyle,
} from 'react-native';

const background = require('../../assets/images/background-image.jpg');

interface Props {
  children: React.ReactNode;
  style?: StyleProp<ViewStyle>;
}

/** The app's standard full-screen backdrop. */
export function ScreenBackground({ children, style }: Props) {
  return (
    <ImageBackground
      source={background}
      style={[styles.fill, style]}
      resizeMode="cover"
    >
      {children}
    </ImageBackground>
  );
}

const styles = StyleSheet.create({
  fill: { flex: 1, width: '100%' },
});
