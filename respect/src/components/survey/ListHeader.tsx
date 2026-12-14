import React from 'react';
import {
  Image,
  StyleSheet,
  View,
  type ImageSourcePropType,
} from 'react-native';
import { colors, radius, spacing } from '../../theme';

export function ListHeader({ source }: { source: ImageSourcePropType }) {
  return (
    <View style={styles.box}>
      <Image
        style={styles.image}
        source={source}
        resizeMode="contain"
        accessibilityIgnoresInvertColors
      />
    </View>
  );
}

const styles = StyleSheet.create({
  box: {
    height: 220,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.background,
    borderRadius: radius.md,
    margin: spacing.sm,
    marginBottom: spacing.md,
  },
  image: { height: '90%', width: '90%' },
});
