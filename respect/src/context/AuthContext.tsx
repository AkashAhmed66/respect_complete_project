import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react';
import { authApi, onUnauthorized } from '../api';
import {
  clearSession,
  getToken,
  loadSession,
  saveSession,
  updateStoredUser,
} from '../storage/session';
import { clearCache, setCacheScope } from '../cache/contentCache';
import { sessionAction } from '../storage/sessionExpiry';
import { saveAccount } from '../storage/preferences';
import { getPushToken } from '../services/push';
import type { User } from '../types/models';

export type AuthStatus = 'loading' | 'signedOut' | 'signedIn';

export interface SignInParams {
  identifier: string;
  password: string;
  /** Remember the identifier on this device for the "saved accounts" screen. */
  remember: boolean;
}

interface AuthContextValue {
  status: AuthStatus;
  user: User | null;
  /**
   * Throws an `ApiError`; branch on `code`: `invalid_credentials`, `factory_suspended`,
   * `rate_limited`, or `network` when offline.
   */
  signIn: (params: SignInParams) => Promise<void>;
  signOut: () => Promise<void>;
  updateUser: (patch: Partial<User>) => Promise<void>;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [status, setStatus] = useState<AuthStatus>('loading');
  const [user, setUser] = useState<User | null>(null);
  // Bumped whenever the session is replaced or dropped, so a late token refresh cannot revive it.
  const sessionVersion = useRef(0);

  useEffect(() => {
    let active = true;
    (async () => {
      const stored = await loadSession();
      if (!active) {
        return;
      }
      const action = stored ? sessionAction(stored.expiresAt) : 'expired';
      if (!stored || action === 'expired') {
        await clearSession();
        if (active) {
          setUser(null);
          setStatus('signedOut');
        }
        return;
      }
      setCacheScope(stored.user.id);
      setUser(stored.user);
      setStatus('signedIn');

      if (action === 'refresh') {
        // Best effort and never blocks start-up. A 401 signs the user out via `onUnauthorized`.
        const version = sessionVersion.current;
        authApi
          .refresh()
          .then(async session => {
            if (active && version === sessionVersion.current) {
              await saveSession(session.user, session.token, session.expiresAt);
              setUser(session.user);
            }
          })
          .catch(() => undefined);
      }
    })();
    return () => {
      active = false;
    };
  }, []);

  const dropSession = useCallback(async () => {
    sessionVersion.current += 1;
    await clearSession();
    // What was saved for this person is not kept after they sign out.
    setCacheScope(null);
    clearCache().catch(() => undefined);
    setUser(null);
    setStatus('signedOut');
  }, []);

  const signOut = useCallback(async () => {
    // Best effort: never block local sign-out on the network. The token is passed explicitly
    // because the stored one is cleared right below.
    const token = await getToken();
    authApi.logout(token).catch(() => undefined);
    await dropSession();
  }, [dropSession]);

  // If the API ever rejects our token (401), drop the local session.
  useEffect(
    () =>
      onUnauthorized(() => {
        dropSession();
      }),
    [dropSession],
  );

  const signIn = useCallback(
    async ({ identifier, password, remember }: SignInParams) => {
      const fcmToken = await getPushToken();
      const session = await authApi.login({ identifier, password, fcmToken });
      sessionVersion.current += 1;
      await saveSession(session.user, session.token, session.expiresAt);
      if (remember) {
        await saveAccount({
          id: session.user.id,
          identifier: identifier.trim(),
          name: session.user.name,
          imageUrl: session.user.imageUrl,
        });
      }
      setCacheScope(session.user.id);
      setUser(session.user);
      setStatus('signedIn');
    },
    [],
  );

  const updateUser = useCallback(
    async (patch: Partial<User>) => {
      if (!user) {
        return;
      }
      const next = { ...user, ...patch };
      await updateStoredUser(next);
      setUser(next);
    },
    [user],
  );

  const value = useMemo(
    () => ({ status, user, signIn, signOut, updateUser }),
    [status, user, signIn, signOut, updateUser],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used inside <AuthProvider>');
  }
  return ctx;
}

/** For screens that only render when signed in. */
export function useCurrentUser(): User {
  const { user } = useAuth();
  if (!user) {
    throw new Error('useCurrentUser called while signed out');
  }
  return user;
}
