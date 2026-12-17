import React, { useCallback, useMemo, useRef, useState } from 'react';
import { Alert } from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { createActionKey, hasErrorCode, surveysApi } from '../api';
import { QuizResult } from '../components/survey/QuizResult';
import { SurveyStepper } from '../components/survey/SurveyStepper';
import { toVerdicts, type Verdict } from '../components/survey/flow';
import { SurveyGate } from '../components/survey/SurveyGate';
import { submitErrorKey } from '../components/survey/submitError';
import { useSurveyDetail } from '../components/survey/useSurveyDetail';
import type { SharedContentParamList } from '../navigation/types';
import type { Question } from '../types/models';
import { isPast } from '../utils/date';
import { feature } from '../theme';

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
  // The last scored attempt that was not perfect; shown until the user tries again.
  const [outcome, setOutcome] = useState<{
    percent: number;
    verdicts: Verdict[];
  } | null>(null);
  // Remounts the stepper so a new attempt starts at question 1.
  const [attemptNo, setAttemptNo] = useState(0);
  const [submitting, setSubmitting] = useState(false);
  const [ended, setEnded] = useState(false);
  const submittingRef = useRef(false);
  // One idempotency key per submit action; kept while it is pending/failed, renewed on success.
  const actionKey = useRef(createActionKey()).current;

  const handleSelect = useCallback((questionId: number, value: number) => {
    setAnswers(prev => ({ ...prev, [questionId]: value }));
  }, []);

  const handleRetry = useCallback(() => {
    setAnswers({});
    setOutcome(null);
    setAttemptNo(n => n + 1);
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
      // Not all correct: show the score and mark each answer; Try again starts over.
      setOutcome({
        percent: result.scorePercent,
        verdicts: toVerdicts(questions, result.results),
      });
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
      {outcome ? (
        <QuizResult
          percent={outcome.percent}
          verdicts={outcome.verdicts}
          onRetry={handleRetry}
        />
      ) : (
        <SurveyStepper
          key={attemptNo}
          questions={questions}
          answers={answers}
          onSelect={handleSelect}
          accent={feature.quiz}
          finalLabel={t('svCheckAnswers')}
          submitting={submitting}
          onSubmit={handleSubmit}
        />
      )}
    </SurveyGate>
  );
}
