import React, { useRef } from 'react';
import {
  Image,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  View,
  type TextInput,
} from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';
import {
  AppText,
  Banner,
  Button,
  LanguageChip,
  ScreenBackground,
  ScreenLoader,
  TextField,
} from '../ui';
import { PasswordField } from './PasswordField';
import { RememberRow } from './RememberRow';
import { useLoginForm } from './useLoginForm';
import { useSavedAccountsRedirect } from './useSavedAccountsRedirect';
import { chooseAnotherAccount } from './selectedAccount';
import { colors, radius, spacing, lazyStyles } from '../../theme';
import type { AuthStackParamList } from '../../navigation/types';

export type LoginMode = 'phone' | 'email';

type Navigation = NativeStackNavigationProp<AuthStackParamList>;

const LOGO_SIZE = 112;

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
    <ScreenBackground variant="brand">
      <KeyboardAvoidingView
        style={styles.fill}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <View style={[styles.language, { marginTop: insets.top }]}>
          <LanguageChip onPress={() => navigation.navigate('changeLanguage')} />
        </View>
        <ScrollView
          contentContainerStyle={styles.content}
          keyboardShouldPersistTaps="handled"
        >
          <Image
            style={styles.logo}
            source={require('../../assets/images/logo.jpg')}
            accessibilityIgnoresInvertColors
          />
          <AppText variant="title" align="center" style={styles.title}>
            {`${t('Welcome')} RESPECT`}
          </AppText>
          <AppText color={colors.textMuted} align="center">
            {t('loginPrompt')}
          </AppText>

          <View style={styles.card}>
            <TextField
              label={isEmail ? t('email') : t('Phone')}
              icon={isEmail ? 'email-outline' : 'phone'}
              value={form.identifier}
              onChangeText={form.setIdentifier}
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
            <View style={styles.gap} />
            <PasswordField
              inputRef={passwordRef}
              label={t('Password')}
              value={form.password}
              onChangeText={form.setPassword}
              autoComplete="current-password"
              textContentType="password"
              returnKeyType="done"
              editable={!form.submitting}
              onSubmitEditing={form.submit}
            />
            <RememberRow
              checked={form.remember}
              onToggle={form.toggleRemember}
            />
            {form.error ? (
              <View style={styles.gap}>
                <Banner kind="error" message={form.error} />
              </View>
            ) : null}
            <Button
              title={t('Login')}
              onPress={form.submit}
              loading={form.submitting}
              style={styles.submit}
            />
            <Button
              variant="ghost"
              size="md"
              title={isEmail ? t('usePhoneInstead') : t('useEmailInstead')}
              onPress={() => {
                chooseAnotherAccount();
                navigation.navigate(isEmail ? 'loginphone' : 'loginemail');
              }}
            />
            <Button
              variant="ghost"
              size="md"
              title={t('forgotPassword')}
              onPress={() => navigation.navigate('forget')}
            />
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </ScreenBackground>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    fill: { flex: 1 },
    language: { alignSelf: 'flex-end', padding: spacing.lg },
    content: {
      alignItems: 'stretch',
      paddingHorizontal: spacing.lg,
      paddingBottom: spacing.xxl,
    },
    logo: {
      alignSelf: 'center',
      width: LOGO_SIZE,
      height: LOGO_SIZE,
      borderRadius: LOGO_SIZE / 2,
    },
    title: { marginTop: spacing.md },
    card: {
      marginTop: spacing.xl,
      padding: spacing.xl,
      backgroundColor: colors.surface,
      borderRadius: radius.xl,
      borderWidth: 1,
      borderColor: colors.border,
    },
    gap: { marginTop: spacing.md },
    submit: { marginTop: spacing.lg, marginBottom: spacing.sm },
  }),
);
