import React from 'react';
import { StyleSheet, View } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText } from '../ui';
import { colors, feature, radius, spacing, lazyStyles } from '../../theme';

/** A tip's category: coloured tag icon + short word (never colour alone). */
export function CategoryChip({ label }: { label: string }) {
  return (
    <View style={styles.chip}>
      <Icon name="tag-outline" size={16} color={feature.tips} />
      <AppText variant="caption" style={styles.text}>
        {label}
      </AppText>
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    chip: {
      alignSelf: 'flex-start',
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.xs,
      paddingHorizontal: spacing.sm,
      paddingVertical: spacing.xs,
      borderRadius: radius.pill,
      borderWidth: 1,
      borderColor: feature.tips,
      backgroundColor: colors.surface,
    },
    text: { fontWeight: '600' },
  }),
);
