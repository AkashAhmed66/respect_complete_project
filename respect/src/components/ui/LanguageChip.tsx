import React from 'react';
import { StyleSheet } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { useTranslation } from 'react-i18next';
import { AppText } from './AppText';
import { PressableScale } from './PressableScale';
import { LANGUAGES, normaliseLanguage } from '../../i18n/languages';
import { colors, radius, spacing } from '../../theme';

/** Shows the current language in its own script, so anyone can find how to change it. */
export function LanguageChip({ onPress }: { onPress: () => void }) {
  const { t, i18n } = useTranslation();
  const code = normaliseLanguage(i18n.language);
  const current = LANGUAGES.find(language => language.code === code);

  return (
    <PressableScale
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={t('language')}
      style={styles.chip}
    >
      <Icon name="translate" size={20} color={colors.primary} />
      <AppText variant="label" color={colors.primary} style={styles.text}>
        {current?.nativeName ?? 'English'}
      </AppText>
    </PressableScale>
  );
}

const styles = StyleSheet.create({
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
  text: { marginStart: spacing.xs, fontWeight: '700' },
});
