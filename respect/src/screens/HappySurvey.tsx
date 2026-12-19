import React from 'react';
import { useClearBadgeWhileFocused } from '../hooks/useClearBadgeWhileFocused';
import HappySurveys from '../components/HappySurveys';

/** The satisfaction surveys list; opening it (or new surveys arriving while it is open) clears the survey badge. */
export default function HappySurvey() {
  useClearBadgeWhileFocused('survey');

  return <HappySurveys />;
}
