import React from 'react';
import { ScrollView } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import Header from '../components/Header';
import Services from '../components/Services';
import { ReportHero } from '../components/home/ReportHero';
import { ScreenBackground } from '../components/ui';
import { spacing } from '../theme';
import type { HomeStackParamList } from '../navigation/types';

const Homescreen = () => {
  const insets = useSafeAreaInsets();
  const navigation =
    useNavigation<NativeStackNavigationProp<HomeStackParamList, 'home'>>();

  return (
    <ScreenBackground>
      <ScrollView
        contentContainerStyle={{
          paddingTop: insets.top,
          paddingBottom: spacing.xl,
        }}
      >
        <Header
          onChangeLanguage={() => navigation.navigate('changeLanguage')}
        />
        <ReportHero />
        <Services />
      </ScrollView>
    </ScreenBackground>
  );
};

export default Homescreen;
