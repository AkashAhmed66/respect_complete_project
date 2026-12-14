import React, { useCallback, useMemo, useRef, useState } from 'react';
import { Alert, ScrollView, StyleSheet, Text, View } from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { createActionKey, hasErrorCode, surveysApi } from '../api';
import { QuestionCard } from '../components/survey/QuestionCard';
import { SubmitButton } from '../components/survey/SubmitButton';
import { SurveyGate } from '../components/survey/SurveyGate';
import { submitErrorKey } from '../components/survey/submitError';
import { useSurveyDetail } from '../components/survey/useSurveyDetail';
import type { Review } from '../components/survey/OptionGroup';
import type { SharedContentParamList } from '../navigation/types';
import type { Question } from '../types/models';
import { isPast } from '../utils/date';
import { colors, fontSize, radius, spacing } from '../theme';

type Props = NativeStackScreenProps<SharedContentParamList, 'viewSurvey'>;

const NO_QUESTIONS: Question[] = [];

export default function ViewSurvey({ route, navigation }: Props) {
  const surveyId = route.params.id;
  const { t } = useTranslation();
  const loadDetail = useCallback(
    () => surveysApi.fetchSurvey(surveyId),
    [surveyId],
  );
  const { status, detail, errorKind, retry } = useSurveyDetail(
    loadDetail,
    'submitedSurvey',
  );
  const questions = detail?.questions ?? NO_QUESTIONS;

  const [answers, setAnswers] = useState<Record<number, number>>({});
  // Verdicts of the last scored attempt, per question; cleared when the user changes that answer.
  const [reviews, setReviews] = useState<Record<number, Review>>({});
  const [percent, setPercent] = useState<number | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [ended, setEnded] = useState(false);
  const submittingRef = useRef(false);
  // One idempotency key per submit action; kept while it is pending/failed, renewed on success.
  const actionKey = useRef(createActionKey()).current;

  const handleSelect = useCallback((questionId: number, value: number) => {
    setAnswers(prev => ({ ...prev, [questionId]: value }));
    setReviews(prev => {
      if (!(questionId in prev)) {
        return prev;
      }
      const next = { ...prev };
      delete next[questionId];
      return next;
    });
  }, []);

  const payload = useMemo(
    () =>
      questions.map(question => ({
        questionId: question.id,
        option: answers[question.id],
      })),
    [questions, answers],
  );

  const handleSubmit = async () => {
    if (submittingRef.current) {
      return;
    }
    if (questions.some(question => answers[question.id] === undefined)) {
      Alert.alert(t('answerAllQuestions'));
      return;
    }

    submittingRef.current = true;
    setSubmitting(true);
    try {
      const result = await surveysApi.submitAttempt(
        surveyId,
        payload,
        actionKey.get(JSON.stringify(payload)),
      );
      actionKey.reset();
      if (result.passed) {
        navigation.replace('SurveySubmit', { score: result.scorePercent });
        return;
      }
      // Not all correct: show the score, mark each answer, allow another attempt.
      const verdicts = new Map(
        result.results.map(item => [item.questionId, item.correct]),
      );
      const next: Record<number, Review> = {};
      questions.forEach(question => {
        next[question.id] = {
          correct: verdicts.get(question.id) === true,
          selected: answers[question.id],
        };
      });
      setReviews(next);
      setPercent(result.scorePercent);
    } catch (error) {
      if (hasErrorCode(error, 'already_submitted')) {
        navigation.replace('submitedSurvey');
        return;
      }
      if (hasErrorCode(error, 'survey_ended')) {
        setEnded(true);
      } else {
        Alert.alert(t(submitErrorKey(error)));
      }
    }
    submittingRef.current = false;
    setSubmitting(false);
  };

  return (
    <SurveyGate
      status={status}
      errorKind={errorKind}
      onRetry={retry}
      ended={ended || isPast(detail?.endsAt)}
      questionCount={questions.length}
    >
      <ScrollView keyboardShouldPersistTaps="handled">
        {percent !== null ? (
          <View style={styles.banner} accessibilityRole="alert">
            <Text style={styles.bannerText}>
              {t('achieved')}
              {percent.toFixed(2)}% {t('score')}. {t('tryAgain')}.
            </Text>
          </View>
        ) : null}
        {questions.map(question => (
          <QuestionCard
            key={question.id}
            question={question}
            selected={answers[question.id]}
            onSelect={handleSelect}
            disabled={submitting}
            review={reviews[question.id]}
          />
        ))}
        <SubmitButton pending={submitting} onPress={handleSubmit} />
      </ScrollView>
    </SurveyGate>
  );
}

const styles = StyleSheet.create({
  banner: {
    backgroundColor: colors.background,
    borderRadius: radius.sm,
    padding: 5,
    marginHorizontal: spacing.sm,
    marginTop: 6,
    marginBottom: 3,
  },
  bannerText: {
    color: colors.danger,
    fontSize: fontSize.title,
    fontWeight: 'bold',
  },
});
