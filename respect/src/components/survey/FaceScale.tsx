import React from 'react';
import { StyleSheet, View } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, PressableScale } from '../ui';
import { faceAt } from './flow';
import { colors, radius, spacing, touch } from '../../theme';
import type { AnswerOption } from '../../types/models';

interface Props {
  options: AnswerOption[];
  selected: number | undefined;
  onSelect: (value: number) => void;
  disabled?: boolean;
}

const SELECTED_SIZE = touch.primary + spacing.sm;

/** Five round faces, happiest first; the chosen one grows and fills, its own label shows below. */
export function FaceScale({ options, selected, onSelect, disabled }: Props) {
  const chosen = options.find(option => option.value === selected);

  return (
    <View>
      <View accessibilityRole="radiogroup" style={styles.row}>
        {options.map((option, index) => {
          const face = faceAt(index);
          if (!face) {
            return null;
          }
          const isSelected = option.value === selected;
          const size = isSelected ? SELECTED_SIZE : touch.primary;
          return (
            <PressableScale
              key={option.value}
              accessibilityRole="radio"
              accessibilityState={{ checked: isSelected, disabled }}
              accessibilityLabel={option.label}
              disabled={disabled}
              onPress={() => onSelect(option.value)}
              style={[
                styles.face,
                {
                  width: size,
                  height: size,
                  borderRadius: size / 2,
                  borderColor: face.color,
                  backgroundColor: isSelected ? face.color : colors.surface,
                },
              ]}
            >
              <Icon
                name={face.icon}
                size={isSelected ? 40 : 34}
                color={isSelected ? colors.onPrimary : face.color}
              />
            </PressableScale>
          );
        })}
      </View>
      <View style={styles.caption} accessibilityLiveRegion="polite">
        {chosen ? (
          <AppText variant="title" align="center">
            {chosen.label}
          </AppText>
        ) : null}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    minHeight: SELECTED_SIZE,
  },
  face: {
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 2,
    borderRadius: radius.pill,
  },
  caption: { minHeight: 28, marginTop: spacing.xl, justifyContent: 'center' },
});
