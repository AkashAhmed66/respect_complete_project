import React from 'react';
import { StyleSheet } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, Badge, IconBadge, PressableScale } from '../ui';
import { chevronIcon } from './chevron';
import { colors, spacing, touch } from '../../theme';

interface Props {
  icon: string;
  /** Colour of the soft icon badge. */
  color: string;
  label: string;
  onPress?: () => void;
  /** Muted text at the end of the row (e.g. the current language). */
  value?: string;
  badge?: number;
  /** Red label for destructive rows such as logout. */
  danger?: boolean;
}

/** A row of the "More" and "Settings" menus: icon, word, optional count, chevron. */
export const MenuRow = React.memo(function MenuRowInner({
  icon,
  color,
  label,
  onPress,
  value,
  badge,
  danger,
}: Props) {
  const tint = danger ? colors.danger : color;
  return (
    <PressableScale
      onPress={onPress}
      disabled={!onPress}
      accessibilityRole={onPress ? 'button' : 'text'}
      accessibilityLabel={[label, badge || value].filter(Boolean).join(', ')}
      style={styles.row}
    >
      <IconBadge name={icon} color={tint} solid={false} size={40} />
      <AppText
        variant="bodyStrong"
        color={danger ? colors.danger : colors.text}
        style={styles.label}
      >
        {label}
      </AppText>
      {badge ? <Badge count={badge} /> : null}
      {value ? (
        <AppText variant="label" color={colors.textMuted} style={styles.value}>
          {value}
        </AppText>
      ) : null}
      {onPress && !danger ? (
        <Icon name={chevronIcon()} size={24} color={colors.textMuted} />
      ) : null}
    </PressableScale>
  );
});

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    minHeight: touch.primary,
    paddingVertical: spacing.sm,
    paddingHorizontal: spacing.md,
  },
  label: { flex: 1, marginStart: spacing.md, marginEnd: spacing.sm },
  value: { marginHorizontal: spacing.sm, flexShrink: 1 },
});
