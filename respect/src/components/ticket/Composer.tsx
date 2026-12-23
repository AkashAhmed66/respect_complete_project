import React from 'react';
import { ActivityIndicator, StyleSheet, TextInput, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { Banner, PressableScale } from '../ui';
import {
  colors,
  fontSize,
  radius,
  spacing,
  touch,
  lazyStyles,
} from '../../theme';

interface Props {
  value: string;
  sending: boolean;
  error: string | null;
  onChange: (value: string) => void;
  onSend: () => void;
}

/** Reply box pinned above the keyboard: a rounded multiline input and a round send button. */
export default function Composer({
  value,
  sending,
  error,
  onChange,
  onSend,
}: Props) {
  const { t } = useTranslation();
  const canSend = value.trim().length > 0 && !sending;
  return (
    <View style={styles.wrap}>
      {error ? <Banner kind="error" message={error} /> : null}
      <View style={styles.row}>
        <TextInput
          accessibilityLabel={t('ticketReplyPlaceholder')}
          placeholder={t('ticketReplyPlaceholder')}
          placeholderTextColor={colors.textSubtle}
          value={value}
          onChangeText={onChange}
          editable={!sending}
          multiline
          maxLength={1000}
          style={styles.input}
        />
        <PressableScale
          haptic
          accessibilityRole="button"
          accessibilityLabel={t('ticketSend')}
          accessibilityState={{ disabled: !canSend, busy: sending }}
          disabled={!canSend}
          onPress={onSend}
          style={[styles.send, !canSend && styles.sendOff]}
        >
          {sending ? (
            <ActivityIndicator color={colors.onPrimary} />
          ) : (
            <Icon name="send" size={22} color={colors.onPrimary} />
          )}
        </PressableScale>
      </View>
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    // No background and no border: the field and the send button float on the page, so the floating tab bar below
    // (whose notch is cut in the page colour) sits on the same surface.
    wrap: {
      gap: spacing.sm,
      padding: spacing.sm,
      backgroundColor: 'transparent',
    },
    row: { flexDirection: 'row', alignItems: 'flex-end', gap: spacing.sm },
    input: {
      flex: 1,
      minHeight: touch.min,
      maxHeight: 120,
      paddingHorizontal: spacing.lg,
      paddingVertical: spacing.sm,
      fontSize: fontSize.body,
      color: colors.text,
      backgroundColor: colors.surfaceSunken,
      borderWidth: 1.5,
      borderColor: colors.border,
      borderRadius: radius.xl,
      textAlignVertical: 'center',
    },
    send: {
      width: touch.min,
      height: touch.min,
      borderRadius: touch.min / 2,
      backgroundColor: colors.primary,
      alignItems: 'center',
      justifyContent: 'center',
    },
    sendOff: { opacity: 0.45 },
  }),
);
