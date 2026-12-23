import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText } from '../ui';
import { colors, radius, spacing, lazyStyles } from '../../theme';

/** Marks what the Super Admin posted or opened: shield icon + the words (never colour alone). */
export function SuperAdminChip() {
  const { t } = useTranslation();
  return (
    <View style={styles.chip}>
      <Icon name="shield-star-outline" size={16} color={colors.primary} />
      <AppText variant="caption" color={colors.primary} style={styles.text}>
        {t('fromSuperAdmin')}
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
      backgroundColor: colors.primarySoft,
    },
    text: { fontWeight: '700' },
  }),
);
