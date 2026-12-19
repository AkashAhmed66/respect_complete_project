import React from 'react';
import Tips from '../components/Tips';
import { ScreenBackground } from '../components/ui';
import { useClearBadgeWhileFocused } from '../hooks/useClearBadgeWhileFocused';

const TipsScScreen = () => {
  // The tab bar clears the badge when the tab opens; this also clears it when a tip arrives while it is open.
  useClearBadgeWhileFocused('tips', { skipFirstOpen: true });
  return (
    <ScreenBackground>
      <Tips />
    </ScreenBackground>
  );
};

export default TipsScScreen;
