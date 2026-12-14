import React from 'react';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { SubmissionResult } from '../components/survey/SubmissionResult';
import type { SharedContentParamList } from '../navigation/types';

type Props = NativeStackScreenProps<SharedContentParamList, 'happySubmitted'>;

export default function HappySubmited({ navigation }: Props) {
  const { t } = useTranslation();
  return (
    <SubmissionResult
      title={t('svThankYou')}
      message={t('svSurveySent')}
      onDone={() => navigation.navigate('happySurvey')}
    />
  );
}
