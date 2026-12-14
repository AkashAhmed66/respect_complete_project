import React, { useCallback, useState } from 'react';
import { FlatList, Pressable, StyleSheet, Text, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { ScreenBackground } from '../components/ui';
import { changeLanguage } from '../i18n';
import { LANGUAGES, type Language } from '../i18n/languages';
import { colors, fontSize, spacing } from '../theme';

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
    <Pressable
      style={[styles.item, selected && styles.itemSelected]}
      onPress={() => onSelect(language.code)}
      disabled={disabled}
      accessibilityRole="radio"
      accessibilityState={{ selected, disabled }}
      accessibilityLabel={`${language.nativeName}, ${label}`}
    >
      <View style={styles.names}>
        <Text style={styles.native}>{language.nativeName}</Text>
        <Text style={styles.label}>{label}</Text>
      </View>
      {selected ? (
        <Icon name="check-circle" size={24} color={colors.primary} />
      ) : null}
    </Pressable>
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

const styles = StyleSheet.create({
  container: { paddingVertical: spacing.sm, paddingHorizontal: spacing.md },
  item: {
    flexDirection: 'row',
    alignItems: 'center',
    minHeight: 56,
    padding: spacing.lg,
    backgroundColor: '#f9f9f9',
    marginVertical: spacing.xs,
    borderRadius: 15,
    borderWidth: 2,
    borderColor: 'transparent',
    elevation: 3,
    shadowColor: colors.text,
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
  },
  itemSelected: { borderColor: colors.primary },
  names: { flex: 1 },
  native: { fontSize: fontSize.body, color: colors.text, fontWeight: 'bold' },
  label: { fontSize: fontSize.small, color: colors.textMuted },
});
