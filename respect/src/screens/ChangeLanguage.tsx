import React, { useCallback, useState } from 'react';
import { FlatList, StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, PressableScale, ScreenBackground } from '../components/ui';
import { changeLanguage } from '../i18n';
import { LANGUAGES, type Language } from '../i18n/languages';
import { colors, radius, spacing, lazyStyles } from '../theme';

const MIN_ROW_HEIGHT = 64;

const LanguageRow = React.memo(function LanguageRowInner({
  language,
  label,
  selected,
  disabled,
  onSelect,
}: {
  language: Language;
  label: string;
  selected: boolean;
  disabled: boolean;
  onSelect: (code: string) => void;
}) {
  return (
    <PressableScale
      style={[styles.item, selected && styles.itemSelected]}
      onPress={() => onSelect(language.code)}
      disabled={disabled}
      accessibilityRole="radio"
      accessibilityState={{ selected, disabled }}
      accessibilityLabel={`${language.nativeName}, ${label}`}
    >
      <View style={styles.names}>
        <AppText variant="title">{language.nativeName}</AppText>
        <AppText variant="caption" color={colors.textMuted}>
          {label}
        </AppText>
      </View>
      {selected ? (
        <Icon name="check-circle" size={28} color={colors.primary} />
      ) : null}
    </PressableScale>
  );
});

export default function ChangeLanguage() {
  const { t, i18n } = useTranslation();
  const navigation = useNavigation();
  const [busy, setBusy] = useState(false);

  const select = useCallback(
    async (code: string) => {
      if (code === i18n.language) {
        navigation.goBack();
        return;
      }
      setBusy(true);
      try {
        await changeLanguage(code);
        navigation.goBack();
      } catch {
        setBusy(false);
      }
    },
    [i18n.language, navigation],
  );

  return (
    <ScreenBackground>
      <FlatList
        data={LANGUAGES}
        keyExtractor={item => item.code}
        extraData={i18n.language}
        contentContainerStyle={styles.container}
        renderItem={({ item }) => (
          <LanguageRow
            language={item}
            label={t(item.labelKey)}
            selected={item.code === i18n.language}
            disabled={busy}
            onSelect={select}
          />
        )}
      />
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
    names: { flex: 1 },
  }),
);
