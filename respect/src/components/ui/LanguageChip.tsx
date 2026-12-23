import React from 'react';
import { StyleSheet } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { useTranslation } from 'react-i18next';
import { AppText } from './AppText';
import { PressableScale } from './PressableScale';
import { LANGUAGES, normaliseLanguage } from '../../i18n/languages';
import { colors, radius, spacing, lazyStyles } from '../../theme';

/** Shows the current language in its own script, so anyone can find how to change it. */
export function LanguageChip({
  onPress,
  onDark = false,
}: {
  onPress: () => void;
  onDark?: boolean;
}) {
  const { t, i18n } = useTranslation();
  const code = normaliseLanguage(i18n.language);
  const current = LANGUAGES.find(language => language.code === code);

  return (
    <PressableScale
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={t('language')}
      style={[styles.chip, onDark && styles.chipDark]}
    >
      <Icon
        name="translate"
        size={20}
        color={onDark ? colors.surface : colors.primary}
      />
      <AppText
        variant="label"
        color={onDark ? colors.surface : colors.primary}
        style={styles.text}
      >
        {current?.nativeName ?? 'English'}
      </AppText>
    </PressableScale>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    chip: {
      flexDirection: 'row',
      alignItems: 'center',
      minHeight: 44,
      paddingHorizontal: spacing.md,
      borderRadius: radius.pill,
      backgroundColor: colors.surface,
      borderWidth: 1.5,
      borderColor: colors.primarySoft,
    },
    chipDark: {
      backgroundColor: 'rgba(255,255,255,0.16)',
      borderColor: 'rgba(255,255,255,0.35)',
    },
    text: { marginStart: spacing.xs, fontWeight: '700' },
  }),
);
