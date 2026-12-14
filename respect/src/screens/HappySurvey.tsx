import React, { useCallback } from 'react';
import { useFocusEffect } from '@react-navigation/native';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import HappySurveys from '../components/HappySurveys';

/** The satisfaction surveys list; opening it clears the survey badge. */
export default function HappySurvey() {
  const { flush } = useNotificationCounts();

  useFocusEffect(
    useCallback(() => {
      flush('survey');
    }, [flush]),
  );

  return <HappySurveys />;
}
