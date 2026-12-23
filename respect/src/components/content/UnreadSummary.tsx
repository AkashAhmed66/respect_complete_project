import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, StitchLine } from '../ui';
import { colors, radius, spacing, lazyStyles } from '../../theme';

interface Props {
  count: number;
  /** The feature colour. */
  accent: string;
  icon: string;
}

/** "N new" pill and a stitch above a list; nothing when everything has been opened. */
export function UnreadSummary({ count, accent, icon }: Props) {
  const { t } = useTranslation();
  if (count <= 0) {
    return null;
  }
  return (
    <View style={styles.wrap}>
      <View
        accessible
        accessibilityLiveRegion="polite"
        style={[styles.pill, { borderColor: accent }]}
      >
        <Icon name={icon} size={20} color={accent} />
        <AppText variant="label" style={styles.text}>
          {t('newCount', { count })}
        </AppText>
      </View>
      <StitchLine />
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    wrap: {
      marginHorizontal: spacing.lg,
      marginTop: spacing.xs,
      marginBottom: spacing.sm,
      gap: spacing.md,
    },
    pill: {
      alignSelf: 'flex-start',
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.sm,
      minHeight: 36,
      paddingHorizontal: spacing.md,
      borderRadius: radius.pill,
      borderWidth: 1.5,
      backgroundColor: colors.surface,
    },
    text: { fontWeight: '700' },
  }),
);
