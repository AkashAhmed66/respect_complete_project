import { useCallback, useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../../context/AuthContext';
import { hasErrorCode } from '../../api';
import { loginErrorKey } from './loginError';
import { clearSelectedAccount, getSelectedIdentifier } from './selectedAccount';

export function useLoginForm() {
  const { signIn } = useAuth();
  const { t } = useTranslation();
  const [identifier, setIdentifier] = useState(
    () => getSelectedIdentifier() ?? '',
  );
  const [password, setPassword] = useState('');
  const [remember, setRemember] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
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
    const id = identifier.trim();
    const pass = password.trim();
    if (!id || !pass) {
      setError(t('enterCredentials'));
      return;
    }
    inFlight.current = true;
    setError(null);
    setSubmitting(true);
    try {
      await signIn({ identifier: id, password: pass, remember });
      clearSelectedAccount();
    } catch (e) {
      setError(t(loginErrorKey(e)));
      if (hasErrorCode(e, 'invalid_credentials') && mounted.current) {
        setPassword('');
      }
    } finally {
      inFlight.current = false;
      if (mounted.current) {
        setSubmitting(false);
      }
    }
  }, [identifier, password, remember, signIn, t]);

  return {
    identifier,
    setIdentifier,
    password,
    setPassword,
    remember,
    toggleRemember: () => setRemember(r => !r),
    submitting,
    error,
    submit,
  };
}
