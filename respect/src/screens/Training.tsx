import React, { useCallback } from 'react';
import { useFocusEffect } from '@react-navigation/native';
import Trainings from '../components/Trainings';
import { ScreenBackground } from '../components/ui';
import { useNotificationCounts } from '../context/NotificationCountsContext';

const Training = () => {
  const { flush } = useNotificationCounts();

  useFocusEffect(
    useCallback(() => {
      flush('training');
    }, [flush]),
  );

  return (
    <ScreenBackground>
      <Trainings />
    </ScreenBackground>
  );
};

export default Training;
