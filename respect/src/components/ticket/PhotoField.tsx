import React from 'react';
import { Image, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, PressableScale } from '../ui';
import type { PickedImage } from './useTicketImage';
import { colors, radius, spacing, touch, lazyStyles } from '../../theme';

interface Props {
  image: PickedImage | null;
  disabled: boolean;
  onPick: () => void;
  onClear: () => void;
}

/** Optional photo: a large dashed box to tap, or the preview with a remove button. */
export default function PhotoField({
  image,
  disabled,
  onPick,
  onClear,
}: Props) {
  const { t } = useTranslation();
  if (image) {
    return (
      <View>
        <Image
          style={styles.preview}
          source={{ uri: image.uri }}
          accessibilityLabel={t('ticketAttachedImage')}
          accessibilityIgnoresInvertColors
        />
        <PressableScale
          accessibilityRole="button"
          accessibilityLabel={t('ticketRemoveImage')}
          onPress={onClear}
          disabled={disabled}
          hitSlop={8}
          style={styles.remove}
        >
          <Icon name="close" size={22} color={colors.onPrimary} />
        </PressableScale>
      </View>
    );
  }
  return (
    <PressableScale
      accessibilityRole="button"
      accessibilityLabel={t('ticketUploadImage')}
      onPress={onPick}
      disabled={disabled}
      style={styles.box}
    >
      <Icon name="camera-plus" size={36} color={colors.accent} />
      <AppText variant="bodyStrong" align="center">
        {t('ticketAddPhoto')}
      </AppText>
    </PressableScale>
  );
}

const styles = lazyStyles(() =>
  StyleSheet.create({
    box: {
      minHeight: 120,
      alignItems: 'center',
      justifyContent: 'center',
      gap: spacing.sm,
      padding: spacing.lg,
      backgroundColor: colors.surface,
      borderRadius: radius.lg,
      borderWidth: 2,
      borderStyle: 'dashed',
      borderColor: colors.accent,
    },
    preview: {
      width: '100%',
      height: 200,
      borderRadius: radius.lg,
      backgroundColor: colors.surfaceSunken,
    },
    remove: {
      position: 'absolute',
      top: spacing.sm,
      end: spacing.sm,
      width: touch.min,
      height: touch.min,
      borderRadius: touch.min / 2,
      backgroundColor: colors.danger,
      alignItems: 'center',
      justifyContent: 'center',
    },
  }),
);
