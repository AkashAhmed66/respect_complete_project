import React from 'react';
import Notices from '../components/Notices';
import { ScreenBackground } from '../components/ui';
import { useClearBadgeWhileFocused } from '../hooks/useClearBadgeWhileFocused';

const Notice = () => {
  // The tab bar clears the badge when the tab opens; this also clears it when a notice arrives while it is open.
  useClearBadgeWhileFocused('notice', { skipFirstOpen: true });
  return (
    <ScreenBackground>
      <Notices />
    </ScreenBackground>
  );
};

export default Notice;
