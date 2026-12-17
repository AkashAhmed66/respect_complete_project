import { I18nManager } from 'react-native';

/** The "go forward" chevron, mirrored for right-to-left languages. */
export function chevronIcon(): string {
  return I18nManager.isRTL ? 'chevron-left' : 'chevron-right';
}
