import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { Button } from '../ui';
import { colors, spacing, lazyStyles } from '../../theme';

interface Props {
  showBack: boolean;
  onBack: () => void;
  nextLabel: string;
  nextEnabled: boolean;
  loading?: boolean;
  onNext: () => void;
}

/** The sticky bottom bar: Back (from question 2) and the big Next / final action. */
export function StepBar({
  showBack,
  onBack,
  nextLabel,
  nextEnabled,
  loading,
  onNext,
}: Props) {
  const { t } = useTranslation();
  return (
    <View style={styles.bar}>
      {showBack ? (
        <Button
          variant="ghost"
          size="md"
          title={t('back')}
          icon="arrow-left"
          disabled={loading}
          onPress={onBack}
          style={styles.back}
        />
      ) : null}
      <Button
        size="lg"
        title={nextLabel}
        disabled={!nextEnabled}
        loading={loading}
        onPress={onNext}
        style={styles.next}
      />
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    bar: {
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.md,
      padding: spacing.lg,
      backgroundColor: colors.surface,
      borderTopWidth: 1,
      borderTopColor: colors.divider,
    },
    back: { paddingHorizontal: spacing.lg },
    next: { flex: 1 },
  }),
);
