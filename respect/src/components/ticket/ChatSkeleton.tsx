import React from 'react';
import { StyleSheet, View } from 'react-native';
import { SkeletonBlock } from '../ui';
import { radius, spacing } from '../../theme';

/** The shape of a ticket header and a few bubbles while the conversation loads. */
export default function ChatSkeleton() {
  return (
    <View
      style={styles.wrap}
      accessibilityRole="progressbar"
      importantForAccessibility="yes"
    >
      <SkeletonBlock height={96} round={radius.lg} />
      <View style={styles.left}>
        <SkeletonBlock width="65%" height={64} round={radius.lg} />
      </View>
      <View style={styles.right}>
        <SkeletonBlock width="50%" height={48} round={radius.lg} />
      </View>
      <View style={styles.left}>
        <SkeletonBlock width="55%" height={48} round={radius.lg} />
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: { padding: spacing.lg, gap: spacing.md },
  left: { alignItems: 'flex-start' },
  right: { alignItems: 'flex-end' },
});
