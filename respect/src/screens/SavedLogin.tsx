import React, { useCallback, useEffect, useState } from 'react';
import {
  Alert,
  Image,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { ScreenBackground, ScreenLoader } from '../components/ui';
import {
  chooseAnotherAccount,
  setSelectedIdentifier,
} from '../components/auth/selectedAccount';
import {
  getSavedAccounts,
  removeSavedAccount,
  type SavedAccount,
} from '../storage/preferences';
import { colors, fontSize, radius, spacing } from '../theme';
import type { AuthStackParamList } from '../navigation/types';

type Navigation = NativeStackNavigationProp<AuthStackParamList, 'saveLogin'>;

const avatarFallback = require('../assets/images/logo.jpg');

const AccountRow = React.memo(function AccountRowInner({
  account,
  onSelect,
  onRemove,
}: {
  account: SavedAccount;
  onSelect: (account: SavedAccount) => void;
  onRemove: (account: SavedAccount) => void;
}) {
  const { t } = useTranslation();
  const uri = account.imageUrl ?? undefined;
  return (
    <View style={styles.row}>
      <Pressable
        style={styles.rowMain}
        onPress={() => onSelect(account)}
        onLongPress={() => onRemove(account)}
        accessibilityRole="button"
        accessibilityLabel={account.name}
      >
        <Image source={uri ? { uri } : avatarFallback} style={styles.avatar} />
        <Text style={styles.name} numberOfLines={1}>
          {account.name}
        </Text>
      </Pressable>
      <Pressable
        style={styles.remove}
        onPress={() => onRemove(account)}
        accessibilityRole="button"
        accessibilityLabel={t('removeAccount')}
      >
        <Text style={styles.removeText}>✕</Text>
      </Pressable>
    </View>
  );
});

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
        />
        <Text style={styles.welcome}>{t('Welcome')}</Text>
        <Text style={styles.title}>Respect</Text>
        <View style={styles.list}>
          {accounts.map(account => (
            <AccountRow
              key={account.id}
              account={account}
              onSelect={select}
              onRemove={remove}
            />
          ))}
        </View>
        <Pressable
          style={styles.another}
          onPress={chooseAnother}
          accessibilityRole="button"
          accessibilityLabel={t('useAnotherAccount')}
        >
          <Text style={styles.anotherText}>{t('useAnotherAccount')}</Text>
        </Pressable>
      </ScrollView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  content: {
    alignItems: 'center',
    paddingTop: spacing.xl * 3,
    paddingBottom: spacing.xl * 2,
  },
  logo: { height: 150, width: 150, borderRadius: 70 },
  welcome: { fontSize: fontSize.heading, color: colors.text },
  title: { fontSize: 40, color: colors.text },
  list: { width: '100%', marginTop: spacing.xl },
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#edece8',
    marginVertical: spacing.xs,
    marginHorizontal: spacing.sm,
    borderRadius: 15,
    elevation: 3,
  },
  rowMain: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    padding: spacing.md,
  },
  avatar: { width: 50, height: 50, borderRadius: 25, marginEnd: spacing.md },
  name: { flex: 1, fontSize: fontSize.body, color: colors.text },
  remove: {
    width: 44,
    height: 44,
    marginEnd: spacing.sm,
    borderRadius: 22,
    backgroundColor: colors.danger,
    alignItems: 'center',
    justifyContent: 'center',
  },
  removeText: {
    color: colors.background,
    fontSize: fontSize.title,
    fontWeight: 'bold',
  },
  another: {
    alignSelf: 'stretch',
    minHeight: 48,
    marginHorizontal: spacing.sm,
    marginTop: spacing.sm,
    backgroundColor: colors.primary,
    borderRadius: radius.md,
    alignItems: 'center',
    justifyContent: 'center',
    elevation: 3,
  },
  anotherText: {
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
});
