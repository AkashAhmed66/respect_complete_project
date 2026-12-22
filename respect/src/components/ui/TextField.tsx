import React, { forwardRef, useState } from 'react';
import { StyleSheet, TextInput, View, type TextInputProps } from 'react-native';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText } from './AppText';
import { colors, radius, spacing, touch, lazyStyles } from '../../theme';

interface Props extends TextInputProps {
  label?: string;
  helper?: string;
  /** Shown instead of `helper`, in red with an icon. */
  error?: string | null;
  /** Leading MaterialCommunityIcons name. */
  icon?: string;
  /** Trailing control (e.g. show/hide password button). */
  trailing?: React.ReactNode;
  multiline?: boolean;
}

/** A labelled, 56 dp input. The label stays visible (never only a placeholder) so nobody forgets what to type. */
export const TextField = forwardRef<TextInput, Props>(function TextFieldBase(
  {
    label,
    helper,
    error,
    icon,
    trailing,
    multiline,
    style,
    onFocus,
    onBlur,
    ...rest
  },
  ref,
) {
  const [focused, setFocused] = useState(false);
  const borderStyle = {
    borderColor: error
      ? colors.danger
      : focused
      ? colors.primary
      : colors.border,
    borderWidth: focused || error ? 2 : 1.5,
  };

  return (
    <View>
      {label ? (
        <AppText variant="label" color={colors.textMuted} style={styles.label}>
          {label}
        </AppText>
      ) : null}
      <View
        style={[
          styles.box,
          multiline ? styles.boxMultiline : styles.boxSingle,
          borderStyle,
        ]}
      >
        {icon ? (
          <Icon
            name={icon}
            size={22}
            color={focused ? colors.primary : colors.textMuted}
            style={styles.icon}
          />
        ) : null}
        <TextInput
          ref={ref}
          multiline={multiline}
          placeholderTextColor={colors.textSubtle}
          accessibilityLabel={label ?? rest.placeholder}
          {...rest}
          onFocus={event => {
            setFocused(true);
            onFocus?.(event);
          }}
          onBlur={event => {
            setFocused(false);
            onBlur?.(event);
          }}
          style={[styles.input, multiline && styles.inputMultiline, style]}
        />
        {trailing}
      </View>
      {error ? (
        <View style={styles.messageRow}>
          <Icon name="alert-circle" size={16} color={colors.danger} />
          <AppText
            variant="caption"
            color={colors.danger}
            style={styles.message}
          >
            {error}
          </AppText>
        </View>
      ) : helper ? (
        <AppText
          variant="caption"
          color={colors.textMuted}
          style={styles.helper}
        >
          {helper}
        </AppText>
      ) : null}
    </View>
  );
});

const styles = lazyStyles(() =>
  StyleSheet.create({
    label: { marginBottom: spacing.xs },
    box: {
      flexDirection: 'row',
      alignItems: 'center',
      backgroundColor: colors.surface,
      borderRadius: radius.md,
      paddingHorizontal: spacing.md,
    },
    boxSingle: { minHeight: touch.primary },
    boxMultiline: {
      minHeight: 140,
      alignItems: 'flex-start',
      paddingVertical: spacing.sm,
    },
    icon: { marginEnd: spacing.sm },
    input: {
      flex: 1,
      fontSize: 16,
      color: colors.text,
      paddingVertical: spacing.sm,
      includeFontPadding: false,
    },
    inputMultiline: { minHeight: 120, textAlignVertical: 'top' },
    messageRow: {
      flexDirection: 'row',
      alignItems: 'center',
      marginTop: spacing.xs,
    },
    message: { marginStart: spacing.xs, flexShrink: 1 },
    helper: { marginTop: spacing.xs },
  }),
);
