import React from 'react';
import { StyleSheet } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, PressableScale } from '../ui';
import { colors, spacing, touch } from '../../theme';

/** "Remember me" as a full-width 48 dp row with a clear checkbox. */
export function RememberRow({
  checked,
  onToggle,
}: {
  checked: boolean;
  onToggle: () => void;
}) {
  const { t } = useTranslation();
  return (
    <PressableScale
      onPress={onToggle}
      accessibilityRole="checkbox"
      accessibilityState={{ checked }}
      accessibilityLabel={t('remember')}
      style={styles.row}
    >
      <Icon
        name={checked ? 'checkbox-marked' : 'checkbox-blank-outline'}
        size={28}
        color={checked ? colors.primary : colors.textMuted}
      />
      <AppText style={styles.text}>{t('remember')}</AppText>
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    minHeight: touch.min,
    marginTop: spacing.xs,
  },
  text: { marginStart: spacing.sm, flexShrink: 1 },
});
