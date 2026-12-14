import React from 'react';
import { StyleSheet, View } from 'react-native';
import { AppText, IconBadge } from '../ui';
import { colors, spacing } from '../../theme';
import type { OnboardingSlide } from './slides';

const BADGE_SIZE = 144;

interface Props {
  slide: OnboardingSlide;
  title: string;
  body: string;
  width: number;
}

export function OnboardingSlideView({ slide, title, body, width }: Props) {
  return (
    <View style={[styles.slide, { width }]}>
      <IconBadge name={slide.icon} color={slide.color} size={BADGE_SIZE} />
      <AppText variant="display" align="center" style={styles.title}>
        {title}
      </AppText>
      <AppText variant="body" color={colors.textMuted} align="center">
        {body}
      </AppText>
    </View>
  );
}

const styles = StyleSheet.create({
  slide: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: spacing.xl,
  },
  title: { marginTop: spacing.xxl, marginBottom: spacing.md },
});
