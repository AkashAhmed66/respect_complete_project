import React from 'react';
import { ActivityIndicator, Pressable, StyleSheet, Text } from 'react-native';
import { useTranslation } from 'react-i18next';
import { colors, fontSize, spacing } from '../../theme';

interface Props {
  pending: boolean;
  onPress: () => void;
}

export function SubmitButton({ pending, onPress }: Props) {
  const { t } = useTranslation();
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={t('submit')}
      accessibilityState={{ disabled: pending, busy: pending }}
      disabled={pending}
      onPress={onPress}
      style={[styles.button, pending && styles.pending]}
    >
      {pending ? (
        <ActivityIndicator color={colors.background} />
      ) : (
        <Text style={styles.text}>{t('submit')}</Text>
      )}
    </Pressable>
  );
}

const styles = StyleSheet.create({
  button: {
    minHeight: 44,
    margin: spacing.md,
    marginBottom: spacing.xl,
    backgroundColor: colors.primary,
    borderRadius: 25,
    alignItems: 'center',
    justifyContent: 'center',
  },
  pending: { opacity: 0.6 },
  text: {
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
});
