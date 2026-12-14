import React, { useCallback, useState } from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { AppText, StitchProgress } from '../ui';
import { ChoiceRows } from './ChoiceRows';
import { FaceScale } from './FaceScale';
import { StepBar } from './StepBar';
import {
  canAdvance,
  hasFaceScale,
  isLastStep,
  nextStep,
  previousStep,
} from './flow';
import { colors, spacing } from '../../theme';
import { haptics } from '../../utils/haptics';
import type { Question } from '../../types/models';

interface Props {
  questions: Question[];
  answers: Record<number, number>;
  onSelect: (questionId: number, value: number) => void;
  /** Feature colour for progress and the selected mark. */
  accent: string;
  /** Text of the button on the last question ("Check my answers", "Send"). */
  finalLabel: string;
  submitting: boolean;
  onSubmit: () => void;
}

/** One question per screen with progress on top and a sticky Back / Next bar. */
export function SurveyStepper({
  questions,
  answers,
  onSelect,
  accent,
  finalLabel,
  submitting,
  onSubmit,
}: Props) {
  const { t } = useTranslation();
  const [index, setIndex] = useState(0);
  const total = questions.length;
  const question = questions[index];
  const last = isLastStep(index, total);

  const handleSelect = useCallback(
    (value: number) => {
      haptics.tap();
      onSelect(question.id, value);
    },
    [onSelect, question.id],
  );

  return (
    <View style={styles.fill}>
      <View style={styles.top}>
        <StitchProgress step={index + 1} total={total} color={accent} />
        <AppText
          variant="label"
          color={colors.textMuted}
          accessibilityLiveRegion="polite"
        >
          {t('svQuestionOf', { current: index + 1, total })}
        </AppText>
      </View>
      <ScrollView
        key={question.id}
        contentContainerStyle={styles.body}
        keyboardShouldPersistTaps="handled"
      >
        <AppText variant="title" align="left" style={styles.question}>
          {question.text}
        </AppText>
        {hasFaceScale(question.options.length) ? (
          <FaceScale
            options={question.options}
            selected={answers[question.id]}
            onSelect={handleSelect}
            disabled={submitting}
          />
        ) : (
          <ChoiceRows
            options={question.options}
            selected={answers[question.id]}
            onSelect={handleSelect}
            disabled={submitting}
            accent={accent}
          />
        )}
      </ScrollView>
      <StepBar
        showBack={index > 0}
        onBack={() => setIndex(previousStep(index))}
        nextLabel={last ? finalLabel : t('next')}
        nextEnabled={canAdvance(question, answers)}
        loading={last && submitting}
        onNext={last ? onSubmit : () => setIndex(nextStep(index, total))}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  fill: { flex: 1 },
  top: { padding: spacing.lg, gap: spacing.sm },
  body: { padding: spacing.lg, paddingTop: spacing.sm, gap: spacing.xl },
  question: { minHeight: 28 },
});
