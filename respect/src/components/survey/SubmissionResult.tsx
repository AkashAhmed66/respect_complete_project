import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { AppText, Button, ScreenBackground, SuccessMark } from '../ui';
import { colors, spacing } from '../../theme';

interface Props {
  title: string;
  /** One calm sentence under the title. */
  message: string;
  /** The quiz score, shown as a big number. */
  score?: number;
  /** "Already done" uses a calm blue check instead of the success green. */
  calm?: boolean;
  onDone: () => void;
}

/** The one "you're done" / "already done" screen for quizzes and satisfaction surveys. */
export function SubmissionResult({
  title,
  message,
  score,
  calm,
  onDone,
}: Props) {
  const { t } = useTranslation();

  return (
    <ScreenBackground style={styles.screen}>
      <View style={styles.center}>
        <SuccessMark color={calm ? colors.primary : colors.success} />
        <AppText variant="title" align="center" style={styles.title}>
          {title}
        </AppText>
        {score !== undefined ? (
          <AppText variant="display" align="center">
            {`${Math.round(score)}%`}
          </AppText>
        ) : null}
        <AppText color={colors.textMuted} align="center">
          {message}
        </AppText>
      </View>
      <Button title={t('done')} onPress={onDone} />
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  screen: { padding: spacing.xl },
  center: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: spacing.md,
  },
  title: { marginTop: spacing.lg },
});
