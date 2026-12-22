import React from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, Button } from '../ui';
import { roundPercent, type Verdict } from './flow';
import { colors, feature, radius, spacing, lazyStyles } from '../../theme';

interface Props {
  percent: number;
  verdicts: Verdict[];
  onRetry: () => void;
}

const RING = 128;

/** After a quiz that was not perfect: the score, each answer marked right or wrong, and Try again. */
export function QuizResult({ percent, verdicts, onRetry }: Props) {
  const { t } = useTranslation();
  const shown = roundPercent(percent);

  return (
    <View style={styles.fill}>
      <ScrollView contentContainerStyle={styles.body}>
        <View
          style={styles.ring}
          accessible
          accessibilityLiveRegion="polite"
          accessibilityLabel={t('svScoreCopy', { percent: shown })}
        >
          <AppText variant="display">{`${shown}%`}</AppText>
        </View>
        <AppText variant="title" align="center">
          {t('svNotYet')}
        </AppText>
        <AppText color={colors.textMuted} align="center">
          {t('svNotYetHint')}
        </AppText>
        <View style={styles.list}>
          {verdicts.map(verdict => {
            const tone = verdict.correct ? colors.success : colors.danger;
            const word = verdict.correct ? t('svRight') : t('svWrong');
            return (
              <View key={verdict.questionId} style={styles.item}>
                <Icon
                  name={verdict.correct ? 'check-circle' : 'close-circle'}
                  size={28}
                  color={tone}
                />
                <View style={styles.itemText}>
                  <AppText variant="label" color={tone}>
                    {word}
                  </AppText>
                  <AppText variant="bodyStrong">{verdict.text}</AppText>
                </View>
              </View>
            );
          })}
        </View>
      </ScrollView>
      <View style={styles.bar}>
        <Button title={t('svTryAgain')} icon="refresh" onPress={onRetry} />
      </View>
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    fill: { flex: 1 },
    body: { padding: spacing.lg, gap: spacing.md, alignItems: 'stretch' },
    ring: {
      alignSelf: 'center',
      width: RING,
      height: RING,
      borderRadius: RING / 2,
      borderWidth: 8,
      borderColor: feature.quiz,
      backgroundColor: colors.surface,
      alignItems: 'center',
      justifyContent: 'center',
      marginVertical: spacing.md,
    },
    list: { gap: spacing.sm, marginTop: spacing.md },
    item: {
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.md,
      padding: spacing.md,
      backgroundColor: colors.surface,
      borderRadius: radius.lg,
      borderWidth: 1.5,
      borderColor: colors.divider,
    },
    itemText: { flex: 1 },
    bar: {
      padding: spacing.lg,
      backgroundColor: colors.surface,
      borderTopWidth: 1,
      borderTopColor: colors.divider,
    },
  }),
);
