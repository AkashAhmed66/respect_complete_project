import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  View,
  type TextInput,
} from 'react-native';
import { useTranslation } from 'react-i18next';
import { Banner, Button, ScreenBackground } from '../components/ui';
import { PasswordField } from '../components/auth/PasswordField';
import {
  MIN_PASSWORD_LENGTH,
  passwordProblem,
  type PasswordField as FieldName,
} from '../components/profile/passwordRules';
import { fieldError, meApi, toApiError } from '../api';
import { spacing } from '../theme';

interface FieldIssue {
  field: FieldName;
  message: string;
}

export default function ChangePassword() {
  const { t } = useTranslation();
  const [oldPass, setOldPass] = useState('');
  const [newPass, setNewPass] = useState('');
  const [confirm, setConfirm] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [issue, setIssue] = useState<FieldIssue | null>(null);
  const [banner, setBanner] = useState<{
    kind: 'error' | 'success';
    message: string;
  } | null>(null);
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

  const submit = useCallback(async () => {
    if (inFlight.current) {
      return;
    }
    const problem = passwordProblem(oldPass, newPass, confirm);
    if (problem) {
      setBanner(null);
      setIssue({
        field: problem.field,
        message: t(problem.key, { count: MIN_PASSWORD_LENGTH }),
      });
      return;
    }
    inFlight.current = true;
    setSubmitting(true);
    setIssue(null);
    setBanner(null);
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
      setBanner({ kind: 'success', message: t('passwordChanged') });
    } catch (e) {
      if (mounted.current) {
        const { kind } = toApiError(e);
        // 422: `current_password` = wrong old password, `password` = rejected new password.
        if (fieldError(e, 'current_password')) {
          setIssue({ field: 'old', message: t('oldPasswordWrong') });
        } else {
          let key = 'errorLoading';
          if (kind === 'network') key = 'networkError';
          else if (kind === 'rateLimited') key = 'tooManyAttempts';
          else if (kind === 'validation') key = 'passwordTooShort';
          setBanner({
            kind: 'error',
            message: t(key, { count: MIN_PASSWORD_LENGTH }),
          });
        }
      }
    } finally {
      inFlight.current = false;
      if (mounted.current) {
        setSubmitting(false);
      }
    }
  }, [oldPass, newPass, confirm, t]);

  const errorFor = (field: FieldName) =>
    issue?.field === field ? issue.message : null;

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
          <PasswordField
            label={t('oldPassLabel')}
            value={oldPass}
            onChangeText={setOldPass}
            error={errorFor('old')}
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
            label={t('newPassLabel')}
            helper={t('passwordMinHelper', { count: MIN_PASSWORD_LENGTH })}
            value={newPass}
            onChangeText={setNewPass}
            error={errorFor('new')}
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
            label={t('confirmPassLabel')}
            value={confirm}
            onChangeText={setConfirm}
            error={errorFor('confirm')}
            textContentType="newPassword"
            autoComplete="new-password"
            returnKeyType="done"
            editable={!submitting}
            onSubmitEditing={submit}
          />
          {banner ? (
            <View style={styles.gap}>
              <Banner kind={banner.kind} message={banner.message} />
            </View>
          ) : null}
          <Button
            title={t('save')}
            onPress={submit}
            loading={submitting}
            style={styles.save}
          />
        </ScrollView>
      </KeyboardAvoidingView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  fill: { flex: 1 },
  content: { padding: spacing.lg },
  gap: { marginTop: spacing.lg },
  save: { marginTop: spacing.xl },
});
