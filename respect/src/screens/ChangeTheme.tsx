import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, PressableScale, ScreenBackground } from '../components/ui';
import type { ThemePreference } from '../storage/preferences';
import { colors, lazyStyles, radius, spacing } from '../theme';
import { useTheme } from '../theme/ThemeProvider';

const MIN_ROW_HEIGHT = 64;

const CHOICES: readonly {
  value: ThemePreference;
  icon: string;
  labelKey: string;
  hintKey?: string;
}[] = [
  {
    value: 'system',
    icon: 'theme-light-dark',
    labelKey: 'themeSystem',
    hintKey: 'themeSystemHint',
  },
  { value: 'light', icon: 'white-balance-sunny', labelKey: 'themeLight' },
  { value: 'dark', icon: 'weather-night', labelKey: 'themeDark' },
];

/** Light, dark, or follow the phone. The change applies at once and is remembered. */
export default function ChangeTheme() {
  const { t } = useTranslation();
  const { preference, setPreference } = useTheme();

  return (
    <ScreenBackground>
      <View style={styles.container}>
        {CHOICES.map(choice => {
          const selected = choice.value === preference;
          return (
            <PressableScale
              key={choice.value}
              style={[styles.item, selected && styles.itemSelected]}
              onPress={() => setPreference(choice.value)}
              accessibilityRole="radio"
              accessibilityState={{ selected }}
              accessibilityLabel={t(choice.labelKey)}
            >
              <View style={styles.iconBox}>
                <Icon name={choice.icon} size={26} color={colors.primary} />
              </View>
              <View style={styles.names}>
                <AppText variant="title">{t(choice.labelKey)}</AppText>
                {choice.hintKey ? (
                  <AppText variant="caption" color={colors.textMuted}>
                    {t(choice.hintKey)}
                  </AppText>
                ) : null}
              </View>
              {selected ? (
                <Icon name="check-circle" size={28} color={colors.primary} />
              ) : null}
            </PressableScale>
          );
        })}
      </View>
    </ScreenBackground>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    container: { padding: spacing.lg },
    item: {
      flexDirection: 'row',
      alignItems: 'center',
      minHeight: MIN_ROW_HEIGHT,
      paddingVertical: spacing.md,
      paddingHorizontal: spacing.lg,
      backgroundColor: colors.surface,
      marginBottom: spacing.md,
      borderRadius: radius.lg,
      borderWidth: 1.5,
      borderColor: colors.border,
    },
    itemSelected: {
      backgroundColor: colors.primarySoft,
      borderColor: colors.primary,
    },
    iconBox: { marginEnd: spacing.md },
    names: { flex: 1 },
  }),
);
