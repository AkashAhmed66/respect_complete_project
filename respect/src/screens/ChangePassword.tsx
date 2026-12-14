import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useTranslation } from 'react-i18next';
import { ScreenBackground } from '../components/ui';
import { PasswordField } from '../components/auth/PasswordField';
import { fieldError, meApi, toApiError } from '../api';
import { colors, fontSize, radius, spacing } from '../theme';

/** The API rejects shorter passwords. */
const MIN_LENGTH = 8;

type Feedback = { kind: 'error' | 'success'; message: string } | null;

export default function ChangePassword() {
  const { t } = useTranslation();
  const [oldPass, setOldPass] = useState('');
  const [newPass, setNewPass] = useState('');
  const [confirm, setConfirm] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [feedback, setFeedback] = useState<Feedback>(null);
  const newRef = useRef<TextInput>(null);
  const confirmRef = useRef<TextInput>(null);
  const mounted = useRef(true);
  const inFlight = useRef(false);

  useEffect(() => {
    mounted.current = true;
    return () => {
      mounted.current = false;
    };
  }, []);

  const validate = useCallback((): string | null => {
    if (!oldPass || !newPass || !confirm) {
      return t('fillAllFields');
    }
    if (newPass.length < MIN_LENGTH) {
      return t('passwordTooShort', { count: MIN_LENGTH });
    }
    if (newPass !== confirm) {
      return t('passwordsDoNotMatch');
    }
    if (newPass === oldPass) {
      return t('newPasswordSameAsOld');
    }
    return null;
  }, [oldPass, newPass, confirm, t]);

  const submit = useCallback(async () => {
    if (inFlight.current) {
      return;
    }
    const problem = validate();
    if (problem) {
      setFeedback({ kind: 'error', message: problem });
      return;
    }
    inFlight.current = true;
    setSubmitting(true);
    setFeedback(null);
    try {
      await meApi.changePassword({
        currentPassword: oldPass,
        password: newPass,
        passwordConfirmation: confirm,
      });
      if (!mounted.current) {
        return;
      }
      setOldPass('');
      setNewPass('');
      setConfirm('');
      setFeedback({ kind: 'success', message: t('passwordChanged') });
    } catch (e) {
      if (mounted.current) {
        const { kind } = toApiError(e);
        // 422: `current_password` = wrong old password, `password` = rejected new password.
        let key = 'errorLoading';
        if (kind === 'network') key = 'networkError';
        else if (kind === 'rateLimited') key = 'tooManyAttempts';
        else if (fieldError(e, 'current_password')) key = 'oldPasswordWrong';
        else if (kind === 'validation') key = 'passwordTooShort';
        setFeedback({
          kind: 'error',
          message: t(key, { count: MIN_LENGTH }),
        });
      }
    } finally {
      inFlight.current = false;
      if (mounted.current) {
        setSubmitting(false);
      }
    }
  }, [validate, oldPass, newPass, confirm, t]);

  return (
    <ScreenBackground>
      <KeyboardAvoidingView
        style={styles.fill}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          contentContainerStyle={styles.content}
          keyboardShouldPersistTaps="handled"
        >
          <Text style={styles.hint}>{t('strongPass')}</Text>
          <PasswordField
            value={oldPass}
            onChangeText={setOldPass}
            placeholder={t('oldPass')}
            textContentType="password"
            autoComplete="current-password"
            returnKeyType="next"
            blurOnSubmit={false}
            editable={!submitting}
            onSubmitEditing={() => newRef.current?.focus()}
          />
          <View style={styles.gap} />
          <PasswordField
            inputRef={newRef}
            value={newPass}
            onChangeText={setNewPass}
            placeholder={t('newPass')}
            textContentType="newPassword"
            autoComplete="new-password"
            returnKeyType="next"
            blurOnSubmit={false}
            editable={!submitting}
            onSubmitEditing={() => confirmRef.current?.focus()}
          />
          <View style={styles.gap} />
          <PasswordField
            inputRef={confirmRef}
            value={confirm}
            onChangeText={setConfirm}
            placeholder={t('confirmPass')}
            textContentType="newPassword"
            autoComplete="new-password"
            returnKeyType="done"
            editable={!submitting}
            onSubmitEditing={submit}
          />
          {feedback ? (
            <Text
              style={feedback.kind === 'error' ? styles.error : styles.success}
              accessibilityLiveRegion="polite"
            >
              {feedback.message}
            </Text>
          ) : null}
          <Pressable
            style={[styles.button, submitting && styles.buttonDisabled]}
            onPress={submit}
            disabled={submitting}
            accessibilityRole="button"
            accessibilityLabel={t('submit')}
            accessibilityState={{ disabled: submitting, busy: submitting }}
          >
            {submitting ? (
              <ActivityIndicator color={colors.background} />
            ) : (
              <Text style={styles.buttonText}>{t('submit')}</Text>
            )}
          </Pressable>
        </ScrollView>
      </KeyboardAvoidingView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  fill: { flex: 1 },
  content: { padding: spacing.lg },
  hint: {
    color: colors.text,
    fontSize: fontSize.small,
    marginBottom: spacing.md,
  },
  gap: { height: spacing.md },
  error: {
    color: colors.danger,
    marginTop: spacing.md,
    fontSize: fontSize.small,
  },
  success: {
    color: colors.success,
    marginTop: spacing.md,
    fontSize: fontSize.small,
  },
  button: {
    minHeight: 48,
    marginTop: spacing.xl,
    backgroundColor: colors.primary,
    borderRadius: radius.md,
    alignItems: 'center',
    justifyContent: 'center',
  },
  buttonDisabled: { opacity: 0.6 },
  buttonText: {
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
});
