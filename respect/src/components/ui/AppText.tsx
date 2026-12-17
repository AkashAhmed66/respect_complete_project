import React from 'react';
import { StyleSheet, Text, type TextProps } from 'react-native';
import { colors, typography, type TextVariant } from '../../theme';

interface Props extends TextProps {
  variant?: TextVariant;
  color?: string;
  align?: 'auto' | 'left' | 'right' | 'center';
}

/**
 * The one text component. Honours the phone's font-size setting, but caps growth so layouts stay intact.
 */
export function AppText({
  variant = 'body',
  color = colors.text,
  align,
  style,
  ...rest
}: Props) {
  return (
    <Text
      maxFontSizeMultiplier={1.4}
      {...rest}
      style={[
        typography[variant],
        styles.base,
        { color },
        align ? { textAlign: align } : null,
        style,
      ]}
    />
  );
}

const styles = StyleSheet.create({
  base: { includeFontPadding: false },
});
