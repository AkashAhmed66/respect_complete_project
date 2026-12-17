import React, { useCallback, useMemo, useRef, useState } from 'react';
import { Alert } from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { createActionKey, hasErrorCode, surveysApi } from '../api';
import { SurveyStepper } from '../components/survey/SurveyStepper';
import { SurveyGate } from '../components/survey/SurveyGate';
import { submitErrorKey } from '../components/survey/submitError';
import { useSurveyDetail } from '../components/survey/useSurveyDetail';
import type { SharedContentParamList } from '../navigation/types';
import type { Question } from '../types/models';
import { isPast } from '../utils/date';
import { feature } from '../theme';

type Props = NativeStackScreenProps<SharedContentParamList, 'viewHappySurvey'>;

const NO_QUESTIONS: Question[] = [];

export default function ViewHappySurvey({ route, navigation }: Props) {
  const surveyId = route.params.id;
  const { t } = useTranslation();
  const loadDetail = useCallback(
    () => surveysApi.fetchHappinessSurvey(surveyId),
    [surveyId],
  );
  const { status, detail, errorKind, retry } = useSurveyDetail(
    loadDetail,
    'submitedSurveyHappy',
  );
  const questions = detail?.questions ?? NO_QUESTIONS;

  // Keyed by question id; the value is the option the user picked.
  const [answers, setAnswers] = useState<Record<number, number>>({});
  const [submitting, setSubmitting] = useState(false);
  const [ended, setEnded] = useState(false);
  const submittingRef = useRef(false);
  const actionKey = useRef(createActionKey()).current;

  const handleSelect = useCallback((questionId: number, value: number) => {
    setAnswers(prev => ({ ...prev, [questionId]: value }));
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
      await surveysApi.submitHappinessResponse(
        surveyId,
        payload,
        actionKey.get(JSON.stringify(payload)),
      );
      actionKey.reset();
      navigation.replace('happySubmitted');
      return;
    } catch (error) {
      if (hasErrorCode(error, 'already_submitted')) {
        navigation.replace('submitedSurveyHappy');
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
      <SurveyStepper
        questions={questions}
        answers={answers}
        onSelect={handleSelect}
        accent={feature.survey}
        finalLabel={t('svSend')}
        submitting={submitting}
        onSubmit={handleSubmit}
      />
    </SurveyGate>
  );
}
