import React from 'react';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { SubmissionResult } from '../components/survey/SubmissionResult';
import type { SharedContentParamList } from '../navigation/types';

type Props = NativeStackScreenProps<SharedContentParamList, 'SurveySubmit'>;

export default function SurveySubmitSuccess({ route, navigation }: Props) {
  const { t } = useTranslation();
  return (
    <SubmissionResult
      title={t('svWellDone')}
      score={route.params.score}
      message={t('svQuizPassed')}
      onDone={() => navigation.navigate('survey')}
    />
  );
}
