import React from 'react';
import { StyleSheet, View } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, PressableScale } from '../ui';
import { colors, radius, spacing, touch, lazyStyles } from '../../theme';
import type { AnswerOption } from '../../types/models';

interface Props {
  options: AnswerOption[];
  selected: number | undefined;
  onSelect: (value: number) => void;
  disabled?: boolean;
  accent: string;
}

const ROW_MIN_HEIGHT = 64;

/** Big single-choice rows: the whole row is the target, the radio icon says "pick one". */
export function ChoiceRows({
  options,
  selected,
  onSelect,
  disabled,
  accent,
}: Props) {
  return (
    <View accessibilityRole="radiogroup" style={styles.list}>
      {options.map(option => {
        const isSelected = option.value === selected;
        return (
          <PressableScale
            key={option.value}
            accessibilityRole="radio"
            accessibilityState={{ checked: isSelected, disabled }}
            accessibilityLabel={option.label}
            disabled={disabled}
            onPress={() => onSelect(option.value)}
            style={[
              styles.row,
              isSelected && { backgroundColor: colors.primarySoft },
              isSelected && { borderColor: colors.primary },
            ]}
          >
            <Icon
              name={isSelected ? 'radiobox-marked' : 'radiobox-blank'}
              size={28}
              color={isSelected ? accent : colors.textMuted}
            />
            <AppText variant="bodyStrong" style={styles.label}>
              {option.label}
            </AppText>
          </PressableScale>
        );
      })}
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    list: { gap: spacing.md },
    row: {
      flexDirection: 'row',
      alignItems: 'center',
      minHeight: Math.max(ROW_MIN_HEIGHT, touch.primary),
      paddingVertical: spacing.md,
      paddingHorizontal: spacing.lg,
      backgroundColor: colors.surface,
      borderRadius: radius.lg,
      borderWidth: 2,
      borderColor: colors.divider,
    },
    label: { flex: 1, marginStart: spacing.md },
  }),
);
