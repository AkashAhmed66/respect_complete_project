import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
} from 'react';
import { Appearance, StatusBar } from 'react-native';
import {
  getThemePreference,
  setThemePreference,
  type ThemePreference,
} from '../storage/preferences';
import { setActiveColorScheme, type ColorScheme } from './index';

interface ThemeValue {
  /** The scheme in use right now. */
  scheme: ColorScheme;
  isDark: boolean;
  /** What the user chose: follow the device, or a fixed scheme. */
  preference: ThemePreference;
  setPreference: (preference: ThemePreference) => void;
}

const ThemeContext = createContext<ThemeValue>({
  scheme: 'light',
  isDark: false,
  preference: 'system',
  setPreference: () => {},
});

function deviceScheme(): ColorScheme {
  return Appearance.getColorScheme() === 'dark' ? 'dark' : 'light';
}

function resolve(preference: ThemePreference): ColorScheme {
  return preference === 'system' ? deviceScheme() : preference;
}

/**
 * Reads the saved choice and points the colour tokens at it. Call before the first screen renders, so
 * nothing flashes in the wrong scheme. Never rejects.
 */
export async function loadTheme(): Promise<ThemePreference> {
  let preference: ThemePreference = 'system';
  try {
    preference = await getThemePreference();
  } catch {
    // Keep following the device.
  }
  applyPreference(preference);
  return preference;
}

function applyPreference(preference: ThemePreference): ColorScheme {
  // Also tells Android which night mode to use, so system dialogs and keyboards match the app.
  Appearance.setColorScheme(preference === 'system' ? 'unspecified' : preference);
  const scheme = resolve(preference);
  setActiveColorScheme(scheme);
  return scheme;
}

/**
 * Owns the light/dark choice and the status-bar style. Wrap the screens in `ThemeRemount` so they are
 * rebuilt when the scheme changes.
 */
export function ThemeProvider({
  initial,
  children,
}: {
  initial: ThemePreference;
  children: React.ReactNode;
}) {
  const [preference, setPreferenceState] = useState(initial);
  const [scheme, setScheme] = useState<ColorScheme>(() => resolve(initial));

  const setPreference = useCallback((next: ThemePreference) => {
    setPreferenceState(next);
    setScheme(applyPreference(next));
    setThemePreference(next).catch(() => {});
  }, []);

  // While following the device, switch when the device does.
  useEffect(() => {
    if (preference !== 'system') {
      return undefined;
    }
    const subscription = Appearance.addChangeListener(({ colorScheme }) => {
      const next: ColorScheme = colorScheme === 'dark' ? 'dark' : 'light';
      setActiveColorScheme(next);
      setScheme(next);
    });
    return () => subscription.remove();
  }, [preference]);

  const value = useMemo<ThemeValue>(
    () => ({ scheme, isDark: scheme === 'dark', preference, setPreference }),
    [scheme, preference, setPreference],
  );

  return (
    <ThemeContext.Provider value={value}>
      <StatusBar
        barStyle={scheme === 'dark' ? 'light-content' : 'dark-content'}
        backgroundColor="transparent"
        translucent
      />
      {children}
    </ThemeContext.Provider>
  );
}

/**
 * Rebuilds its children when the scheme changes, so every style sheet and token is read again.
 * (Navigation state is kept by the navigator: see RootNavigator.)
 */
export function ThemeRemount({ children }: { children: React.ReactNode }) {
  const { scheme } = useContext(ThemeContext);
  return <React.Fragment key={scheme}>{children}</React.Fragment>;
}

export function useTheme(): ThemeValue {
  return useContext(ThemeContext);
}
