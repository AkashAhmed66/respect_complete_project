import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { AppText, IconBadge } from '../ui';
import { colors, spacing, lazyStyles } from '../../theme';

const STEPS = [
  { icon: 'inbox-arrow-down', key: 'ticketNext1' },
  { icon: 'account-eye', key: 'ticketNext2' },
  { icon: 'message-reply-text', key: 'ticketNext3' },
] as const;

const DASHES = 3;

/** "What happens next" as three points joined by a vertical running stitch. */
export default function NextSteps() {
  const { t } = useTranslation();
  return (
    <View>
      {STEPS.map((step, index) => (
        <View key={step.key} style={styles.row}>
          <View style={styles.rail}>
            <IconBadge name={step.icon} color={colors.accent} size={44} />
            {index < STEPS.length - 1 ? (
              <View style={styles.stitch}>
                {Array.from({ length: DASHES }, (_, i) => (
                  <View key={i} style={styles.dash} />
                ))}
              </View>
            ) : null}
          </View>
          <AppText variant="bodyStrong" style={styles.text}>
            {t(step.key)}
          </AppText>
        </View>
      ))}
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    row: { flexDirection: 'row', alignItems: 'stretch', gap: spacing.md },
    rail: { alignItems: 'center', width: 44 },
    stitch: {
      flex: 1,
      minHeight: spacing.xl,
      justifyContent: 'space-evenly',
      paddingVertical: spacing.xs,
    },
    dash: {
      width: 2,
      height: 6,
      borderRadius: 1,
      backgroundColor: colors.border,
    },
    text: { flex: 1, paddingTop: spacing.md },
  }),
);
