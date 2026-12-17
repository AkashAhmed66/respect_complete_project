import { feature } from '../../theme';

export interface OnboardingSlide {
  key: string;
  icon: string;
  color: string;
  titleKey: string;
  bodyKey: string;
}

export const ONBOARDING_SLIDES: readonly OnboardingSlide[] = [
  {
    key: 'read',
    icon: 'bullhorn',
    color: feature.notice,
    titleKey: 'onboardReadTitle',
    bodyKey: 'onboardReadBody',
  },
  {
    key: 'learn',
    icon: 'head-lightbulb',
    color: feature.quiz,
    titleKey: 'onboardLearnTitle',
    bodyKey: 'onboardLearnBody',
  },
  {
    key: 'speak',
    icon: 'shield-account',
    color: feature.grievance,
    titleKey: 'onboardSpeakTitle',
    bodyKey: 'onboardSpeakBody',
  },
];
