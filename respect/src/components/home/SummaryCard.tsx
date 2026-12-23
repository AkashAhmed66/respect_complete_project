import React, { useCallback } from 'react';
import { StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, PressableScale } from '../ui';
import { HomeCard } from './HomeCard';
import { isAllCaughtUp, summaryStats, type SummaryStat } from './homeLogic';
import type { ServiceNavigation } from './serviceTiles';
import { useNotificationCounts } from '../../context/NotificationCountsContext';
import { colors, feature, radius, spacing, lazyStyles } from '../../theme';

const LABELS: Record<SummaryStat['key'], string> = {
  notice: 'Notice',
  tips: 'Tips',
  ticket: 'homeReplies',
  todo: 'homeToDo',
};

const COLORS = lazyStyles(
  (): Record<SummaryStat['key'], string> => ({
    notice: feature.notice,
    tips: feature.tips,
    ticket: feature.grievance,
    todo: feature.quiz,
  }),
);

/** "At a glance": what is new for the worker, as four numbers that open their section. */
export function SummaryCard() {
  const { t } = useTranslation();
  const { counts } = useNotificationCounts();
  const stack = useNavigation<ServiceNavigation['stack']>();
  const tabs = useNavigation<ServiceNavigation['tabs']>();
  const caughtUp = isAllCaughtUp(counts);

  const open = useCallback(
    (key: SummaryStat['key']) => {
      switch (key) {
        case 'notice':
          return tabs.navigate('Notice', { screen: 'Notice' });
        case 'tips':
          return tabs.navigate('Tips', { screen: 'Tips' });
        case 'ticket':
          return tabs.navigate('Grievances', { screen: 'ticket' });
        default:
          // "To do" covers quizzes, surveys and trainings: open the one that has something new.
          return counts.quiz > 0
            ? stack.navigate('survey')
            : counts.survey > 0
            ? stack.navigate('happySurvey')
            : stack.navigate('trainings');
      }
    },
    [counts.quiz, counts.survey, stack, tabs],
  );

  return (
    <HomeCard>
      <View style={styles.head}>
        <AppText variant="heading">{t('homeSummary')}</AppText>
        {caughtUp ? (
          <View style={styles.done}>
            <Icon name="check-circle" size={16} color={colors.success} />
            <AppText variant="caption" style={styles.doneText}>
              {t('homeAllCaughtUp')}
            </AppText>
          </View>
        ) : null}
      </View>
      <View style={styles.stats}>
        {summaryStats(counts).map((stat, index) => {
          const label = t(LABELS[stat.key]);
          return (
            <PressableScale
              key={stat.key}
              accessibilityRole="button"
              accessibilityLabel={`${label}: ${stat.count}`}
              onPress={() => open(stat.key)}
              style={[styles.stat, index > 0 && styles.statLine]}
            >
              <AppText
                variant="display"
                color={stat.count > 0 ? COLORS[stat.key] : colors.textSubtle}
              >
                {String(stat.count)}
              </AppText>
              <AppText
                variant="caption"
                color={colors.textMuted}
                numberOfLines={2}
                align="center"
              >
                {label}
              </AppText>
            </PressableScale>
          );
        })}
      </View>
    </HomeCard>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    head: {
      flexDirection: 'row',
      alignItems: 'center',
      justifyContent: 'space-between',
      gap: spacing.sm,
    },
    done: {
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.xs,
      paddingHorizontal: spacing.sm,
      paddingVertical: 2,
      borderRadius: radius.pill,
      backgroundColor: colors.successSoft,
    },
    doneText: { fontWeight: '700' },
    stats: { flexDirection: 'row' },
    stat: {
      flex: 1,
      alignItems: 'center',
      gap: spacing.xs,
      paddingHorizontal: spacing.xs,
    },
    statLine: { borderStartWidth: 1, borderStartColor: colors.divider },
  }),
);
