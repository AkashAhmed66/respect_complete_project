import React from 'react';
import Trainings from '../components/Trainings';
import { ScreenBackground } from '../components/ui';
import { useClearBadgeWhileFocused } from '../hooks/useClearBadgeWhileFocused';

const Training = () => {
  useClearBadgeWhileFocused('training');

  return (
    <ScreenBackground>
      <Trainings />
    </ScreenBackground>
  );
};

export default Training;
