import React from 'react';
import { Image, Pressable, ScrollView, StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';
import Header from '../components/Header';
import Services from '../components/Services';
import { ScreenBackground } from '../components/ui';
import { spacing } from '../theme';
import type { HomeStackParamList } from '../navigation/types';

const Homescreen = () => {
  const { t } = useTranslation();
  const insets = useSafeAreaInsets();
  const navigation =
    useNavigation<NativeStackNavigationProp<HomeStackParamList, 'home'>>();

  return (
    <ScreenBackground>
      <ScrollView
        contentContainerStyle={{
          paddingTop: insets.top,
          paddingBottom: insets.bottom + spacing.lg,
        }}
      >
        <View style={styles.languageRow}>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={t('language')}
            onPress={() => navigation.navigate('changeLanguage')}
            style={styles.language}
          >
            <Image
              style={styles.translate}
              source={require('../assets/images/translate.jpg')}
            />
          </Pressable>
        </View>
        <Header />
        <Services />
      </ScrollView>
    </ScreenBackground>
  );
};

export default Homescreen;

const styles = StyleSheet.create({
  languageRow: { alignItems: 'flex-end', paddingHorizontal: spacing.md },
  language: {
    minHeight: 44,
    minWidth: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
  translate: { height: 35, width: 35 },
});
