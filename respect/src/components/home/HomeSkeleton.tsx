import React from 'react';
import { StyleSheet, View } from 'react-native';
import { SkeletonBlock } from '../ui';
import { HomeCard } from './HomeCard';
import { radius, spacing } from '../../theme';

/** Placeholders for the sections that wait for the server (the summary and the tiles do not). */
export function HomeSkeleton() {
  return (
    <View style={styles.wrap} accessibilityElementsHidden>
      <SkeletonBlock height={220} round={radius.xl} />
      <HomeCard>
        <SkeletonBlock height={20} width="45%" />
        <SkeletonBlock height={56} />
      </HomeCard>
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: {
    gap: spacing.lg,
    marginHorizontal: spacing.lg,
    marginTop: spacing.md,
  },
});
