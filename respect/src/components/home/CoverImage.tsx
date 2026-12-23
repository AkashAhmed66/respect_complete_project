import React, { useState } from 'react';
import { Image, StyleSheet, type ImageRequireSource } from 'react-native';
import { colors, lazyStyles } from '../../theme';

/** A picture that falls back to the bundled default when there is none or it cannot be loaded. */
export function CoverImage({
  uri,
  fallback,
  height,
  radius = 0,
}: {
  uri?: string | null;
  fallback: ImageRequireSource;
  height: number;
  radius?: number;
}) {
  const [failed, setFailed] = useState(false);
  return (
    <Image
      accessibilityIgnoresInvertColors
      source={uri && !failed ? { uri } : fallback}
      onError={() => setFailed(true)}
      resizeMode="cover"
      style={[styles.image, { height, borderRadius: radius }]}
    />
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    image: { width: '100%', backgroundColor: colors.surfaceSunken },
  }),
);
