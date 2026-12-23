import React, { useState } from 'react';
import { Image, StyleSheet, View } from 'react-native';
import { AppText } from './AppText';
import { colors, lazyStyles } from '../../theme';

interface Props {
  uri?: string | null;
  name: string;
  size?: number;
}

/** A person's photo, or their initials on a calm tint when there is none (or it fails to load). */
export function Avatar({ uri, name, size = 56 }: Props) {
  const [failed, setFailed] = useState(false);
  const initials = name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map(part => part.charAt(0).toUpperCase())
    .join('');

  return (
    <View
      style={[
        styles.circle,
        { width: size, height: size, borderRadius: size / 2 },
      ]}
    >
      {uri && !failed ? (
        <Image
          source={{ uri }}
          style={{ width: size, height: size, borderRadius: size / 2 }}
          onError={() => setFailed(true)}
          accessibilityIgnoresInvertColors
        />
      ) : (
        <AppText
          variant="heading"
          color={colors.primary}
          style={{ fontSize: size * 0.38 }}
        >
          {initials || '?'}
        </AppText>
      )}
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    circle: {
      backgroundColor: colors.primarySoft,
      alignItems: 'center',
      justifyContent: 'center',
      overflow: 'hidden',
    },
  }),
);
