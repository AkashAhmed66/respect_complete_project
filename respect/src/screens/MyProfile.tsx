import React, { useCallback } from 'react';
import { Alert, ScrollView, StyleSheet, View } from 'react-native';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { AppText, Avatar, Button, ScreenBackground } from '../components/ui';
import { MenuGroup } from '../components/profile/MenuGroup';
import { MenuRow } from '../components/profile/MenuRow';
import { profileSubtitle } from '../components/profile/profileInfo';
import { useAuth } from '../context/AuthContext';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import { LANGUAGES, normaliseLanguage } from '../i18n/languages';
import { colors, feature, spacing } from '../theme';
import type { MoreStackParamList } from '../navigation/types';

type Navigation = NativeStackNavigationProp<MoreStackParamList, 'myprofile'>;

export default function MyProfile() {
  const { t, i18n } = useTranslation();
  const navigation = useNavigation<Navigation>();
  const { user, signOut } = useAuth();
  const { counts, refresh } = useNotificationCounts();
  const language = LANGUAGES.find(
    item => item.code === normaliseLanguage(i18n.language),
  );

  useFocusEffect(
    useCallback(() => {
      // The badges are already read when the app opens and after every push; only look again if it has been a while.
      refresh({ maxAgeMs: 30_000 });
    }, [refresh]),
  );

  const confirmLogout = useCallback(() => {
    Alert.alert(t('Logout'), t('logoutConfirm'), [
      { text: t('no'), style: 'cancel' },
      { text: t('yes'), style: 'destructive', onPress: () => signOut() },
    ]);
  }, [signOut, t]);

  const name = user?.name ?? '';
  const subtitle = user ? profileSubtitle(user) : '';

  return (
    <ScreenBackground>
      <ScrollView contentContainerStyle={styles.content}>
        <View style={styles.head}>
          <Avatar uri={user?.imageUrl} name={name} size={72} />
          <AppText
            variant="title"
            align="center"
            numberOfLines={2}
            style={styles.name}
          >
            {name}
          </AppText>
          {subtitle ? (
            <AppText variant="label" color={colors.textMuted} align="center">
              {subtitle}
            </AppText>
          ) : null}
          <Button
            variant="secondary"
            size="md"
            icon="account"
            title={t('MyProfile')}
            onPress={() => navigation.navigate('profile')}
            style={styles.profileButton}
          />
        </View>

        <AppText variant="label" color={colors.textMuted} style={styles.group}>
          {t('learnGroup')}
        </AppText>
        <MenuGroup>
          <MenuRow
            icon="head-lightbulb"
            color={feature.quiz}
            label={t('QuizLearn')}
            badge={counts.quiz}
            onPress={() => navigation.navigate('survey')}
          />
          <MenuRow
            icon="emoticon-happy"
            color={feature.survey}
            label={t('SatisfactionSurvey')}
            badge={counts.survey}
            onPress={() => navigation.navigate('happySurvey')}
          />
          <MenuRow
            icon="school"
            color={feature.training}
            label={t('Training')}
            badge={counts.training}
            onPress={() => navigation.navigate('trainings')}
          />
        </MenuGroup>

        <AppText variant="label" color={colors.textMuted} style={styles.group}>
          {t('accountGroup')}
        </AppText>
        <MenuGroup>
          <MenuRow
            icon="cog"
            color={colors.primary}
            label={t('Setting')}
            onPress={() => navigation.navigate('settings')}
          />
          <MenuRow
            icon="translate"
            color={colors.primary}
            label={t('language')}
            value={language?.nativeName}
            onPress={() => navigation.navigate('changeLanguage')}
          />
        </MenuGroup>

        <View style={styles.logout}>
          <MenuGroup>
            <MenuRow
              icon="logout"
              color={colors.danger}
              label={t('Logout')}
              onPress={confirmLogout}
              danger
            />
          </MenuGroup>
        </View>
      </ScrollView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  content: { paddingBottom: spacing.xxl },
  head: {
    alignItems: 'center',
    padding: spacing.xl,
  },
  name: { marginTop: spacing.md },
  profileButton: { marginTop: spacing.lg, alignSelf: 'center' },
  group: {
    marginHorizontal: spacing.xl,
    marginTop: spacing.lg,
    marginBottom: spacing.sm,
  },
  logout: { marginTop: spacing.xl },
});
