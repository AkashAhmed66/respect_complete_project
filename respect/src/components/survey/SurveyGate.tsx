import React from 'react';
import { useTranslation } from 'react-i18next';
import { EmptyState, ErrorState, ScreenBackground, ScreenLoader } from '../ui';
import type { ApiErrorKind } from '../../api';
import type { DetailStatus } from './useSurveyDetail';

interface Props {
  status: DetailStatus;
  errorKind: ApiErrorKind | null;
  onRetry: () => void;
  /** The survey's end time has passed, or the server answered `survey_ended`. */
  ended: boolean;
  questionCount: number;
  children: React.ReactNode;
}

/** Renders `children` only when the survey detail is loaded, open and has questions. */
export function SurveyGate({
  status,
  errorKind,
  onRetry,
  ended,
  questionCount,
  children,
}: Props) {
  const { t } = useTranslation();

  let body: React.ReactNode = children;
  if (status === 'loading') {
    body = <ScreenLoader />;
  } else if (status === 'error') {
    body = (
      <ErrorState
        onRetry={onRetry}
        message={
          errorKind === 'network' ? t('networkError') : t('errorLoading')
        }
      />
    );
  } else if (ended) {
    body = <EmptyState message={t('surveyEnded')} />;
  } else if (questionCount === 0) {
    body = <EmptyState message={t('noData')} />;
  }

  return <ScreenBackground>{body}</ScreenBackground>;
}
