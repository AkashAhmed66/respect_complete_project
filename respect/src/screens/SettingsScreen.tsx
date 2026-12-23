import React from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { ScreenBackground } from '../components/ui';
import { MenuGroup } from '../components/profile/MenuGroup';
import { MenuRow } from '../components/profile/MenuRow';
import { LANGUAGES, normaliseLanguage } from '../i18n/languages';
import { colors, spacing } from '../theme';
import { useTheme } from '../theme/ThemeProvider';
import type { MoreStackParamList } from '../navigation/types';

type Navigation = NativeStackNavigationProp<MoreStackParamList, 'settings'>;

export default function SettingsScreen() {
  const { t, i18n } = useTranslation();
  const navigation = useNavigation<Navigation>();
  const { preference } = useTheme();
  const themeLabel = {
    system: t('themeSystem'),
    light: t('themeLight'),
    dark: t('themeDark'),
  }[preference];
  const current = LANGUAGES.find(
    language => language.code === normaliseLanguage(i18n.language),
  );

  return (
    <ScreenBackground>
      <ScrollView contentContainerStyle={styles.body}>
        <MenuGroup>
          <MenuRow
            icon="translate"
            color={colors.primary}
            label={t('language')}
            value={current?.nativeName}
            onPress={() => navigation.navigate('changeLanguage')}
          />
          <MenuRow
            icon="theme-light-dark"
            color={colors.primary}
            label={t('themeTitle')}
            value={themeLabel}
            onPress={() => navigation.navigate('changeTheme')}
          />
          <MenuRow
            icon="lock-reset"
            color={colors.primary}
            label={t('ChangePass')}
            onPress={() => navigation.navigate('changePassword')}
          />
          <MenuRow
            icon="account"
            color={colors.primary}
            label={t('ChangeProfile')}
            onPress={() => navigation.navigate('profile')}
          />
        </MenuGroup>
        <View style={styles.about}>
          <MenuGroup>
            <MenuRow
              icon="information-outline"
              color={colors.textMuted}
              label={t('Version')}
              value={t('versionNumber')}
            />
          </MenuGroup>
        </View>
      </ScrollView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  body: { paddingVertical: spacing.lg },
  about: { marginTop: spacing.lg },
});
