import React, { useCallback, useEffect, useState } from 'react';
import { Alert, Image, ScrollView, StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import {
  AppText,
  Button,
  ScreenBackground,
  ScreenLoader,
} from '../components/ui';
import { SavedAccountRow } from '../components/auth/SavedAccountRow';
import {
  chooseAnotherAccount,
  setSelectedIdentifier,
} from '../components/auth/selectedAccount';
import {
  getSavedAccounts,
  removeSavedAccount,
  type SavedAccount,
} from '../storage/preferences';
import { colors, spacing } from '../theme';
import type { AuthStackParamList } from '../navigation/types';

type Navigation = NativeStackNavigationProp<AuthStackParamList, 'saveLogin'>;

export default function SavedLogin() {
  const { t } = useTranslation();
  const navigation = useNavigation<Navigation>();
  const [accounts, setAccounts] = useState<SavedAccount[] | null>(null);

  useEffect(() => {
    let active = true;
    getSavedAccounts()
      .then(list => active && setAccounts(list))
      .catch(() => active && setAccounts([]));
    return () => {
      active = false;
    };
  }, []);

  const chooseAnother = useCallback(() => {
    chooseAnotherAccount();
    navigation.navigate('loginphone');
  }, [navigation]);

  const select = useCallback(
    (account: SavedAccount) => {
      setSelectedIdentifier(account.identifier);
      navigation.navigate(
        account.identifier.includes('@') ? 'loginemail' : 'loginphone',
      );
    },
    [navigation],
  );

  const remove = useCallback(
    (account: SavedAccount) => {
      Alert.alert(
        t('removeAccount'),
        t('removeAccountConfirm', { name: account.name }),
        [
          { text: t('no'), style: 'cancel' },
          {
            text: t('yes'),
            style: 'destructive',
            onPress: async () => {
              await removeSavedAccount(account.id);
              const next = await getSavedAccounts();
              setAccounts(next);
              if (next.length === 0) {
                chooseAnother();
              }
            },
          },
        ],
      );
    },
    [t, chooseAnother],
  );

  if (accounts === null) {
    return (
      <ScreenBackground>
        <ScreenLoader />
      </ScreenBackground>
    );
  }

  return (
    <ScreenBackground>
      <ScrollView contentContainerStyle={styles.content}>
        <Image
          style={styles.logo}
          source={require('../assets/images/logo.jpg')}
          accessibilityIgnoresInvertColors
        />
        <AppText variant="title" align="center" style={styles.title}>
          {`${t('Welcome')} RESPECT`}
        </AppText>
        <AppText color={colors.textMuted} align="center">
          {t('chooseAccountPrompt')}
        </AppText>
        <View style={styles.list}>
          {accounts.map(account => (
            <SavedAccountRow
              key={account.id}
              account={account}
              onSelect={select}
              onRemove={remove}
            />
          ))}
        </View>
        <Button
          variant="secondary"
          title={t('useAnotherAccount')}
          onPress={chooseAnother}
        />
      </ScrollView>
    </ScreenBackground>
  );
}

const LOGO_SIZE = 112;

const styles = StyleSheet.create({
  content: {
    padding: spacing.lg,
    paddingTop: spacing.xxl,
    paddingBottom: spacing.xxl,
  },
  logo: {
    alignSelf: 'center',
    width: LOGO_SIZE,
    height: LOGO_SIZE,
    borderRadius: LOGO_SIZE / 2,
  },
  title: { marginTop: spacing.md },
  list: { marginTop: spacing.xl },
});
