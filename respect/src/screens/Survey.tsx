import React, { useCallback } from 'react';
import { useFocusEffect } from '@react-navigation/native';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import Surveys from '../components/Surveys';

/** The "Quiz & Learn" list tab; opening it clears the quiz badge. */
export default function Survey() {
  const { flush } = useNotificationCounts();

  useFocusEffect(
    useCallback(() => {
      flush('quiz');
    }, [flush]),
  );

  return <Surveys />;
}
