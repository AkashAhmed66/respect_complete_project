import React from 'react';
import {
  ActivityIndicator,
  StyleSheet,
  View,
  type StyleProp,
  type ViewStyle,
} from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText } from './AppText';
import { PressableScale } from './PressableScale';
import { colors, radius, spacing, touch, lazyStyles } from '../../theme';

type Variant = 'primary' | 'secondary' | 'danger' | 'ghost';

interface Props {
  title: string;
  onPress: () => void;
  variant?: Variant;
  /** `lg` (56 dp) for the main action on a screen, `md` (48 dp) otherwise. */
  size?: 'md' | 'lg';
  icon?: string;
  loading?: boolean;
  disabled?: boolean;
  style?: StyleProp<ViewStyle>;
  accessibilityLabel?: string;
}

const PALETTE = lazyStyles(
  (): Record<
    Variant,
    { background: string; border: string; text: string }
  > => ({
    primary: {
      background: colors.primary,
      border: colors.primary,
      text: colors.onPrimary,
    },
    danger: {
      background: colors.accent,
      border: colors.accent,
      text: colors.onPrimary,
    },
    secondary: {
      background: colors.surface,
      border: colors.primary,
      text: colors.primary,
    },
    ghost: {
      background: 'transparent',
      border: 'transparent',
      text: colors.primary,
    },
  }),
);

/** A full-width, thumb-sized button. Shows progress and ignores presses while loading. */
export function Button({
  title,
  onPress,
  variant = 'primary',
  size = 'lg',
  icon,
  loading = false,
  disabled = false,
  style,
  accessibilityLabel,
}: Props) {
  const palette = PALETTE[variant];
  const inactive = disabled || loading;

  return (
    <PressableScale
      haptic
      onPress={inactive ? undefined : onPress}
      disabled={inactive}
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel ?? title}
      accessibilityState={{ disabled: inactive, busy: loading }}
      style={[
        styles.base,
        {
          minHeight: size === 'lg' ? touch.primary : touch.min,
          backgroundColor: palette.background,
          borderColor: palette.border,
        },
        disabled && styles.disabled,
        style,
      ]}
    >
      <View style={styles.content}>
        {loading ? (
          <ActivityIndicator color={palette.text} />
        ) : (
          <>
            {icon ? (
              <Icon
                name={icon}
                size={22}
                color={palette.text}
                style={styles.icon}
              />
            ) : null}
            <AppText
              variant="bodyStrong"
              color={palette.text}
              numberOfLines={1}
            >
              {title}
            </AppText>
          </>
        )}
      </View>
    </PressableScale>
  );
}

const styles = StyleSheet.create({
  base: {
    borderRadius: radius.md,
    borderWidth: 1.5,
    paddingHorizontal: spacing.xl,
    justifyContent: 'center',
  },
  content: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
  },
  icon: { marginEnd: spacing.sm },
  disabled: { opacity: 0.45 },
});
