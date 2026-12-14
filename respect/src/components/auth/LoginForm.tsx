import React, { useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';
import AIcon from 'react-native-vector-icons/AntDesign';
import IIcon from 'react-native-vector-icons/Ionicons';
import MIcon from 'react-native-vector-icons/MaterialCommunityIcons';
import { ScreenBackground, ScreenLoader } from '../ui';
import { PasswordField } from './PasswordField';
import { useLoginForm } from './useLoginForm';
import {
  chooseAnotherAccount,
  shouldShowSavedAccounts,
} from './selectedAccount';
import { getSavedAccounts } from '../../storage/preferences';
import { colors, fontSize, radius, spacing } from '../../theme';
import type { AuthStackParamList } from '../../navigation/types';

export type LoginMode = 'phone' | 'email';

type Navigation = NativeStackNavigationProp<AuthStackParamList>;

/** Show the saved-accounts screen first, unless the user chose another account. */
function useSavedAccountsRedirect(navigation: Navigation): boolean {
  const [checking, setChecking] = useState(shouldShowSavedAccounts());

  useEffect(() => {
    if (!checking) {
      return;
    }
    let active = true;
    getSavedAccounts()
      .then(accounts => {
        if (active && accounts.length > 0) {
          navigation.replace('saveLogin');
        } else if (active) {
          setChecking(false);
        }
      })
      .catch(() => active && setChecking(false));
    return () => {
      active = false;
    };
  }, [checking, navigation]);

  return checking;
}

export function LoginForm({ mode }: { mode: LoginMode }) {
  const { t } = useTranslation();
  const navigation = useNavigation<Navigation>();
  const insets = useSafeAreaInsets();
  const form = useLoginForm();
  const passwordRef = useRef<TextInput>(null);
  const checking = useSavedAccountsRedirect(navigation);
  const isEmail = mode === 'email';

  if (checking) {
    return (
      <ScreenBackground>
        <ScreenLoader />
      </ScreenBackground>
    );
  }

  return (
    <ScreenBackground>
      <KeyboardAvoidingView
        style={styles.fill}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <Pressable
          onPress={() => navigation.navigate('changeLanguage')}
          style={[styles.language, { marginTop: insets.top }]}
          accessibilityRole="button"
          accessibilityLabel={t('language')}
        >
          <Image
            style={styles.translate}
            source={require('../../assets/images/translate.jpg')}
          />
        </Pressable>
        <ScrollView
          contentContainerStyle={styles.content}
          keyboardShouldPersistTaps="handled"
        >
          <Image
            style={styles.logo}
            source={require('../../assets/images/logo.jpg')}
          />
          <Text style={styles.title}>RESPECT</Text>
          <Text style={styles.subtitle}>Worker App</Text>

          <View style={styles.form}>
            {form.error ? (
              <Text style={styles.error} accessibilityLiveRegion="polite">
                {form.error}
              </Text>
            ) : null}
            <View style={styles.field}>
              <AIcon name="user" size={28} style={styles.leftIcon} />
              <TextInput
                value={form.identifier}
                onChangeText={form.setIdentifier}
                placeholder={isEmail ? t('email') : t('Phone')}
                accessibilityLabel={isEmail ? t('email') : t('Phone')}
                placeholderTextColor={colors.textSubtle}
                style={styles.input}
                keyboardType={isEmail ? 'email-address' : 'phone-pad'}
                autoComplete={isEmail ? 'email' : 'tel'}
                textContentType={isEmail ? 'emailAddress' : 'telephoneNumber'}
                autoCapitalize="none"
                autoCorrect={false}
                returnKeyType="next"
                editable={!form.submitting}
                onSubmitEditing={() => passwordRef.current?.focus()}
                blurOnSubmit={false}
              />
            </View>
            <PasswordField
              inputRef={passwordRef}
              value={form.password}
              onChangeText={form.setPassword}
              placeholder={t('Password')}
              autoComplete="current-password"
              textContentType="password"
              returnKeyType="done"
              editable={!form.submitting}
              onSubmitEditing={form.submit}
              style={styles.fieldSpacing}
              leftIcon={
                <IIcon name="key-outline" size={26} style={styles.leftIcon} />
              }
            />
            <Pressable
              onPress={form.toggleRemember}
              style={styles.remember}
              accessibilityRole="checkbox"
              accessibilityState={{ checked: form.remember }}
              accessibilityLabel={t('remember')}
            >
              <MIcon
                name={
                  form.remember ? 'checkbox-marked' : 'checkbox-blank-outline'
                }
                size={26}
                color={colors.textMuted}
              />
              <Text style={styles.rememberText}>{t('remember')}</Text>
            </Pressable>
            <Pressable
              style={[styles.button, form.submitting && styles.buttonDisabled]}
              onPress={form.submit}
              disabled={form.submitting}
              accessibilityRole="button"
              accessibilityLabel={t('Login')}
              accessibilityState={{
                disabled: form.submitting,
                busy: form.submitting,
              }}
            >
              {form.submitting ? (
                <ActivityIndicator color={colors.background} />
              ) : (
                <Text style={styles.buttonText}>{t('Login')}</Text>
              )}
            </Pressable>
            <Pressable
              onPress={() => {
                chooseAnotherAccount();
                navigation.navigate(isEmail ? 'loginphone' : 'loginemail');
              }}
              style={styles.link}
              accessibilityRole="link"
            >
              <Text style={styles.linkText}>
                {isEmail ? t('usePhoneInstead') : t('useEmailInstead')}
              </Text>
            </Pressable>
            <Pressable
              onPress={() => navigation.navigate('forget')}
              style={styles.link}
              accessibilityRole="link"
            >
              <Text style={styles.linkText}>{t('forgotPassword')}</Text>
            </Pressable>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  fill: { flex: 1 },
  language: { alignSelf: 'flex-end', padding: spacing.lg },
  translate: { height: 35, width: 35 },
  content: { alignItems: 'center', paddingBottom: spacing.xl * 2 },
  logo: { height: 150, width: 150, borderRadius: 70, marginTop: spacing.xl },
  title: { fontSize: 35, color: colors.text },
  subtitle: { fontSize: fontSize.heading, color: colors.text },
  form: { width: '90%', marginTop: spacing.xl * 2 },
  error: {
    textAlign: 'center',
    color: colors.danger,
    padding: spacing.sm,
    fontSize: fontSize.small,
  },
  field: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.background,
    borderRadius: radius.md,
    elevation: 3,
    shadowColor: colors.text,
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.25,
    shadowRadius: 3.84,
    paddingStart: spacing.sm,
  },
  fieldSpacing: { marginTop: spacing.lg },
  leftIcon: { color: colors.textSubtle, marginEnd: spacing.sm },
  input: { flex: 1, minHeight: 48, color: colors.text },
  remember: {
    flexDirection: 'row',
    alignItems: 'center',
    minHeight: 44,
    marginTop: spacing.sm,
  },
  rememberText: {
    fontSize: fontSize.body,
    color: colors.textMuted,
    marginStart: spacing.sm,
  },
  button: {
    backgroundColor: colors.primary,
    minHeight: 48,
    borderRadius: 25,
    alignItems: 'center',
    justifyContent: 'center',
    alignSelf: 'center',
    width: '70%',
    marginVertical: spacing.lg,
  },
  buttonDisabled: { opacity: 0.6 },
  buttonText: {
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
  link: { minHeight: 44, alignItems: 'center', justifyContent: 'center' },
  linkText: { color: colors.primary, fontSize: fontSize.body },
});
