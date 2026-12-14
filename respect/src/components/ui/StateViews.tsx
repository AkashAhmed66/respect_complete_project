import React from 'react';
import {
  ActivityIndicator,
  Pressable,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useTranslation } from 'react-i18next';
import { colors, fontSize, radius, spacing } from '../../theme';

export function ScreenLoader() {
  return (
    <View style={styles.center} accessibilityRole="progressbar">
      <ActivityIndicator size="large" color={colors.text} />
    </View>
  );
}

export function EmptyState({ message }: { message?: string }) {
  const { t } = useTranslation();
  return (
    <View style={styles.center}>
      <Text style={styles.message}>{message ?? t('noData')}</Text>
    </View>
  );
}

export function ErrorState({
  onRetry,
  message,
}: {
  onRetry: () => void;
  message?: string;
}) {
  const { t } = useTranslation();
  return (
    <View style={styles.center}>
      <Text style={styles.message}>{message ?? t('errorLoading')}</Text>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={t('retry')}
        onPress={onRetry}
        style={styles.retry}
      >
        <Text style={styles.retryText}>{t('retry')}</Text>
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  center: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: spacing.xl,
  },
  message: { color: colors.text, fontSize: fontSize.body, textAlign: 'center' },
  retry: {
    marginTop: spacing.lg,
    backgroundColor: colors.primary,
    borderRadius: radius.pill,
    paddingHorizontal: spacing.xl,
    paddingVertical: spacing.md,
  },
  retryText: {
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
});
