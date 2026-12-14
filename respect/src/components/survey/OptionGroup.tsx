import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { colors, fontSize, radius, spacing } from '../../theme';
import type { AnswerOption } from '../../types/models';

export interface Review {
  /** Whether the user's pick for this question was correct (the right answer is never sent). */
  correct: boolean;
  /** What the user had picked when the attempt was scored. */
  selected: number;
}

interface Props {
  options: AnswerOption[];
  selected: number | undefined;
  onSelect: (value: number) => void;
  disabled?: boolean;
  /** When set, mark the picked option green (correct) or red (wrong). */
  review?: Review;
}

/** The one single-choice radio list used by quizzes and satisfaction surveys. */
export const OptionGroup = React.memo(function OptionGroupBase({
  options,
  selected,
  onSelect,
  disabled,
  review,
}: Props) {
  const { t } = useTranslation();

  return (
    <View accessibilityRole="radiogroup">
      {options.map(option => {
        const isSelected = option.value === selected;
        const picked = review?.selected === option.value;
        const isCorrect = picked && review?.correct === true;
        const isWrong = picked && review?.correct === false;
        const tone = isCorrect
          ? colors.success
          : isWrong
          ? colors.danger
          : colors.text;
        const marker = isCorrect ? '✓' : isWrong ? '✗' : '';
        const verdict = isCorrect
          ? t('correctAnswer')
          : isWrong
          ? t('wrongAnswer')
          : '';

        return (
          <Pressable
            key={option.value}
            accessibilityRole="radio"
            accessibilityState={{ checked: isSelected, disabled }}
            accessibilityLabel={
              verdict ? `${option.label}, ${verdict}` : option.label
            }
            disabled={disabled}
            onPress={() => onSelect(option.value)}
            style={styles.row}
          >
            <View style={[styles.circle, isSelected && { borderColor: tone }]}>
              {isSelected ? (
                <View style={[styles.dot, { backgroundColor: tone }]} />
              ) : null}
            </View>
            <Text style={[styles.label, { color: tone }]}>
              {option.label}
              {marker ? ` ${marker}` : ''}
            </Text>
          </Pressable>
        );
      })}
    </View>
  );
});

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    minHeight: 44,
    paddingVertical: spacing.xs,
  },
  circle: {
    height: 22,
    width: 22,
    borderRadius: radius.pill,
    borderWidth: 2,
    borderColor: colors.text,
    alignItems: 'center',
    justifyContent: 'center',
    marginEnd: spacing.md,
  },
  dot: { height: 11, width: 11, borderRadius: radius.pill },
  label: { flex: 1, fontSize: fontSize.title, fontWeight: 'bold' },
});
