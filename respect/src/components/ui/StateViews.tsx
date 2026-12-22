import React from 'react';
import {
  ActivityIndicator,
  Image,
  StyleSheet,
  View,
  type ImageSourcePropType,
} from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText } from './AppText';
import { Button } from './Button';
import { colors, spacing, lazyStyles } from '../../theme';

export function ScreenLoader() {
  return (
    <View style={styles.center} accessibilityRole="progressbar">
      <ActivityIndicator size="large" color={colors.primary} />
    </View>
  );
}

interface EmptyProps {
  /** A short, friendly sentence. Defaults to "No data found". */
  message?: string;
  /** Optional line under the message that tells the person what to do next. */
  hint?: string;
  /** An illustration; otherwise the icon is used. */
  image?: ImageSourcePropType;
  icon?: string;
  /** An invitation to act, e.g. "Tell us about a problem". */
  actionLabel?: string;
  onAction?: () => void;
}

/** An empty screen is an invitation, not a dead end. */
export function EmptyState({
  message,
  hint,
  image,
  icon = 'inbox-outline',
  actionLabel,
  onAction,
}: EmptyProps) {
  const { t } = useTranslation();
  return (
    <View style={styles.center}>
      {image ? (
        <Image
          source={image}
          style={styles.image}
          resizeMode="contain"
          accessibilityIgnoresInvertColors
        />
      ) : (
        <View style={styles.iconCircle}>
          <Icon name={icon} size={44} color={colors.primary} />
        </View>
      )}
      <AppText variant="heading" align="center" style={styles.message}>
        {message ?? t('noData')}
      </AppText>
      {hint ? (
        <AppText color={colors.textMuted} align="center" style={styles.hint}>
          {hint}
        </AppText>
      ) : null}
      {actionLabel && onAction ? (
        <View style={styles.action}>
          <Button title={actionLabel} onPress={onAction} />
        </View>
      ) : null}
    </View>
  );
}

/** Says what went wrong in plain words and offers the fix. */
export function ErrorState({
  onRetry,
  message,
}: {
  onRetry: () => void;
  message?: string;
}) {
  const { t } = useTranslation();
  return (
    <View style={styles.center}>
      <View style={[styles.iconCircle, styles.errorCircle]}>
        <Icon name="wifi-off" size={44} color={colors.danger} />
      </View>
      <AppText variant="heading" align="center" style={styles.message}>
        {message ?? t('errorLoading')}
      </AppText>
      <View style={styles.action}>
        <Button title={t('retry')} icon="refresh" onPress={onRetry} />
      </View>
    </View>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    center: {
      flex: 1,
      alignItems: 'center',
      justifyContent: 'center',
      padding: spacing.xl,
    },
    iconCircle: {
      width: 96,
      height: 96,
      borderRadius: 48,
      backgroundColor: colors.primarySoft,
      alignItems: 'center',
      justifyContent: 'center',
    },
    errorCircle: { backgroundColor: colors.dangerSoft },
    image: { width: 200, height: 160 },
    message: { marginTop: spacing.lg },
    hint: { marginTop: spacing.sm },
    action: {
      marginTop: spacing.xl,
      alignSelf: 'stretch',
      paddingHorizontal: spacing.xl,
    },
  }),
);
