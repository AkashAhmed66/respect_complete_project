import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { AppText, StitchLine } from '../ui';
import { colors, radius, spacing, lazyStyles } from '../../theme';

interface Props {
  todoCount: number;
  accent: string;
}

/** A compact header: how many are still to do, then the running stitch. */
export function ListHeader({ todoCount, accent }: Props) {
  const { t } = useTranslation();
  return (
    <View style={styles.box}>
      <View style={[styles.pill, { borderColor: accent }]}>
        <AppText variant="label" color={colors.text}>
          {t('svToDo', { count: todoCount })}
        </AppText>
      </View>
      <StitchLine color={accent} />
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    box: {
      paddingHorizontal: spacing.lg,
      paddingBottom: spacing.sm,
      gap: spacing.md,
    },
    pill: {
      alignSelf: 'flex-start',
      paddingHorizontal: spacing.md,
      paddingVertical: spacing.xs,
      borderRadius: radius.pill,
      borderWidth: 1.5,
      backgroundColor: colors.surface,
    },
  }),
);
