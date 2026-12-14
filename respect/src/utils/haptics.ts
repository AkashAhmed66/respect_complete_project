import { Vibration } from 'react-native';

/** Tiny physical confirmation for important taps. Never required to understand the UI. */
export const haptics = {
  tap: () => Vibration.vibrate(8),
  success: () => Vibration.vibrate([0, 12, 60, 18]),
  warning: () => Vibration.vibrate([0, 30, 50, 30]),
};
