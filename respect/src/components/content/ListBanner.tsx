import React from 'react';
import {
  Image,
  StyleSheet,
  View,
  type ImageSourcePropType,
} from 'react-native';
import { colors, radius, spacing } from '../../theme';

/** The illustration shown above a content list. */
export function ListBanner({ source }: { source: ImageSourcePropType }) {
  return (
    <View style={styles.box}>
      <Image
        style={styles.image}
        source={source}
        resizeMode="contain"
        accessibilityElementsHidden
      />
    </View>
  );
}

const styles = StyleSheet.create({
  box: {
    height: 220,
    margin: spacing.md,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.background,
    borderRadius: radius.md,
  },
  image: { height: '90%', width: '90%' },
});
