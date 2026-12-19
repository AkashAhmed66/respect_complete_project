import React from 'react';
import { useClearBadgeWhileFocused } from '../hooks/useClearBadgeWhileFocused';
import Surveys from '../components/Surveys';

/** The "Quiz & Learn" list; opening it (or new quizzes arriving while it is open) clears the quiz badge. */
export default function Survey() {
  useClearBadgeWhileFocused('quiz');

  return <Surveys />;
}
