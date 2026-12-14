import React from 'react';
import { Image, Pressable, StyleSheet, Text } from 'react-native';
import { useTranslation } from 'react-i18next';
import { ScreenBackground } from '../ui';
import { colors, fontSize, spacing } from '../../theme';

interface Props {
  message: string;
  /** Show the celebratory picture (used after a successful quiz). */
  celebrate?: boolean;
  onDone: () => void;
}

/** Shared "you're done" / "already submitted" screen body for quizzes and satisfaction surveys. */
export function SubmissionResult({ message, celebrate, onDone }: Props) {
  const { t } = useTranslation();

  return (
    <ScreenBackground style={styles.center}>
      {celebrate ? (
        <Image
          style={styles.image}
          source={require('../../assets/images/cong.jpg')}
          accessibilityIgnoresInvertColors
        />
      ) : null}
      <Text style={styles.message}>{message}</Text>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={t('ok')}
        onPress={onDone}
        style={styles.button}
      >
        <Text style={styles.buttonText}>{t('ok')}</Text>
      </Pressable>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  center: {
    alignItems: 'center',
    justifyContent: 'center',
    padding: spacing.xl,
  },
  image: {
    height: 150,
    width: '80%',
    borderRadius: 15,
    marginBottom: spacing.md,
  },
  message: { fontSize: 20, color: colors.text, textAlign: 'center' },
  button: {
    minWidth: '70%',
    minHeight: 44,
    marginTop: spacing.xl,
    backgroundColor: colors.primary,
    paddingVertical: 10,
    paddingHorizontal: 60,
    borderRadius: 25,
    alignItems: 'center',
    justifyContent: 'center',
  },
  buttonText: {
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
});
