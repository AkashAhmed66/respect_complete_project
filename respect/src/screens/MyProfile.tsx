import React, { useCallback } from 'react';
import {
  Alert,
  Image,
  ImageBackground,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { BlurView } from '@react-native-community/blur';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { ScreenBackground } from '../components/ui';
import { MenuRow } from '../components/profile/MenuRow';
import { useAuth } from '../context/AuthContext';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import { colors, fontSize, spacing } from '../theme';
import type { MoreStackParamList } from '../navigation/types';

type Navigation = NativeStackNavigationProp<MoreStackParamList, 'myprofile'>;

const avatarFallback = require('../assets/images/user555.jpg');

export default function MyProfile() {
  const { t } = useTranslation();
  const navigation = useNavigation<Navigation>();
  const { user, signOut } = useAuth();
  const { counts, refresh } = useNotificationCounts();

  useFocusEffect(
    useCallback(() => {
      refresh();
    }, [refresh]),
  );

  const confirmLogout = useCallback(() => {
    Alert.alert(t('Logout'), t('logoutConfirm'), [
      { text: t('no'), style: 'cancel' },
      { text: t('yes'), style: 'destructive', onPress: () => signOut() },
    ]);
  }, [signOut, t]);

  const uri = user?.imageUrl ?? undefined;
  const avatar = uri ? { uri } : avatarFallback;

  return (
    <ScreenBackground>
      <ScrollView contentContainerStyle={styles.content}>
        <ImageBackground source={avatar} style={styles.head}>
          <BlurView
            style={StyleSheet.absoluteFill}
            blurType="light"
            blurAmount={10}
          />
          <Image
            style={styles.avatar}
            source={avatar}
            accessibilityIgnoresInvertColors
          />
          <Text style={styles.name} numberOfLines={2}>
            {user?.name}
          </Text>
          <Pressable
            style={styles.profileButton}
            onPress={() => navigation.navigate('profile')}
            accessibilityRole="button"
            accessibilityLabel={t('MyProfile')}
          >
            <Text style={styles.profileButtonText}>{t('MyProfile')}</Text>
          </Pressable>
        </ImageBackground>

        <View style={styles.menu}>
          <MenuRow
            icon={require('../assets/images/quiz141.jpg')}
            label={t('QuizLearn')}
            badge={counts.quiz}
            onPress={() => navigation.navigate('survey')}
          />
          <MenuRow
            icon={require('../assets/images/rate.jpg')}
            label={t('SatisfactionSurvey')}
            badge={counts.survey}
            onPress={() => navigation.navigate('happySurvey')}
          />
          <MenuRow
            icon={require('../assets/images/presentation.jpg')}
            label={t('Training')}
            badge={counts.training}
            onPress={() => navigation.navigate('trainings')}
          />
          <MenuRow
            icon={require('../assets/images/settings.jpg')}
            label={t('Setting')}
            onPress={() => navigation.navigate('settings')}
          />
          <MenuRow
            icon={require('../assets/images/turn-off.jpg')}
            label={t('Logout')}
            onPress={confirmLogout}
          />
        </View>
      </ScrollView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  content: { paddingBottom: spacing.xl },
  head: {
    minHeight: 250,
    width: '100%',
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: spacing.lg,
  },
  avatar: { height: 80, width: 80, borderRadius: 40 },
  name: {
    marginTop: spacing.md,
    color: colors.text,
    fontWeight: 'bold',
    fontSize: fontSize.body,
    textAlign: 'center',
  },
  profileButton: {
    marginTop: spacing.md,
    minHeight: 44,
    minWidth: 100,
    paddingHorizontal: spacing.lg,
    borderRadius: 22,
    backgroundColor: '#14CEE7',
    alignItems: 'center',
    justifyContent: 'center',
  },
  profileButtonText: { color: colors.background, fontSize: fontSize.small },
  menu: { alignItems: 'center', marginTop: spacing.sm },
});
