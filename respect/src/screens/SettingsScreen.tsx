import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { ScreenBackground } from '../components/ui';
import { MenuRow } from '../components/profile/MenuRow';
import { LANGUAGES } from '../i18n/languages';
import { spacing } from '../theme';
import type { MoreStackParamList } from '../navigation/types';

type Navigation = NativeStackNavigationProp<MoreStackParamList, 'settings'>;

export default function SettingsScreen() {
  const { t, i18n } = useTranslation();
  const navigation = useNavigation<Navigation>();
  const current = LANGUAGES.find(language => language.code === i18n.language);

  return (
    <ScreenBackground>
      <View style={styles.body}>
        <MenuRow
          icon={require('../assets/images/translate.jpg')}
          label={t('language')}
          value={current?.nativeName}
          onPress={() => navigation.navigate('changeLanguage')}
        />
        <MenuRow
          icon={require('../assets/images/Version.jpg')}
          label={t('Version')}
          value={t('versionNumber')}
          showChevron={false}
        />
        <MenuRow
          icon={require('../assets/images/key.jpg')}
          label={t('ChangePass')}
          onPress={() => navigation.navigate('changePassword')}
        />
        <MenuRow
          icon={require('../assets/images/user555.jpg')}
          label={t('ChangeProfile')}
          onPress={() => navigation.navigate('profile')}
        />
      </View>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  body: { alignItems: 'center', marginTop: spacing.xs },
});
