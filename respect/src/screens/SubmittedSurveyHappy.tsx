import React from 'react';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { SubmissionResult } from '../components/survey/SubmissionResult';
import type { SharedContentParamList } from '../navigation/types';

type Props = NativeStackScreenProps<
  SharedContentParamList,
  'submitedSurveyHappy'
>;

export default function SubmittedSurveyHappy({ navigation }: Props) {
  const { t } = useTranslation();
  return (
    <SubmissionResult
      message={t('alreadySubmited')}
      onDone={() => navigation.navigate('happySurvey')}
    />
  );
}
