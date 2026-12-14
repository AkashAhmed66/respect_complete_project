import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { colors, fontSize, radius, spacing } from '../../theme';
import { OptionGroup, type Review } from './OptionGroup';
import type { Question } from '../../types/models';

interface Props {
  question: Question;
  selected: number | undefined;
  onSelect: (questionId: number, value: number) => void;
  disabled?: boolean;
  review?: Review;
}

export const QuestionCard = React.memo(function QuestionCardBase({
  question,
  selected,
  onSelect,
  disabled,
  review,
}: Props) {
  const handleSelect = React.useCallback(
    (value: number) => onSelect(question.id, value),
    [onSelect, question.id],
  );

  return (
    <View style={styles.card}>
      <Text style={styles.question}>{question.text}</Text>
      <OptionGroup
        options={question.options}
        selected={selected}
        onSelect={handleSelect}
        disabled={disabled}
        review={review}
      />
    </View>
  );
});

const styles = StyleSheet.create({
  card: {
    backgroundColor: 'rgba(0, 0, 0, 0.1)',
    borderRadius: radius.lg,
    padding: spacing.sm,
    marginHorizontal: spacing.sm,
    marginVertical: 3,
  },
  question: {
    marginHorizontal: 6,
    marginBottom: spacing.xs,
    fontSize: fontSize.body,
    fontWeight: 'bold',
    color: colors.text,
  },
});
