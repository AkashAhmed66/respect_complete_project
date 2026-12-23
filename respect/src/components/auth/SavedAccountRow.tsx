import React from 'react';
import { StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import { AppText, Avatar, PressableScale } from '../ui';
import { chevronIcon } from '../profile/chevron';
import type { SavedAccount } from '../../storage/preferences';
import { colors, radius, spacing, touch, lazyStyles } from '../../theme';

interface Props {
  account: SavedAccount;
  onSelect: (account: SavedAccount) => void;
  onRemove: (account: SavedAccount) => void;
}

/** A saved account: tap the big row to log in, the ✕ to forget it. */
export const SavedAccountRow = React.memo(function SavedAccountRowInner({
  account,
  onSelect,
  onRemove,
}: Props) {
  const { t } = useTranslation();
  return (
    <View style={styles.row}>
      <PressableScale
        onPress={() => onSelect(account)}
        onLongPress={() => onRemove(account)}
        accessibilityRole="button"
        accessibilityLabel={`${account.name}, ${account.identifier}`}
        style={styles.main}
      >
        <Avatar uri={account.imageUrl} name={account.name} size={56} />
        <View style={styles.text}>
          <AppText variant="bodyStrong" numberOfLines={1}>
            {account.name}
          </AppText>
          <AppText variant="label" color={colors.textMuted} numberOfLines={1}>
            {account.identifier}
          </AppText>
        </View>
        <Icon name={chevronIcon()} size={24} color={colors.textMuted} />
      </PressableScale>
      <PressableScale
        onPress={() => onRemove(account)}
        accessibilityRole="button"
        accessibilityLabel={t('removeAccount')}
        style={styles.remove}
      >
        <Icon name="close-circle-outline" size={26} color={colors.danger} />
      </PressableScale>
    </View>
  );
});

const styles = lazyStyles(() =>
  StyleSheet.create({
    row: {
      flexDirection: 'row',
      alignItems: 'center',
      backgroundColor: colors.surface,
      borderRadius: radius.lg,
      borderWidth: 1,
      borderColor: colors.border,
      marginBottom: spacing.md,
    },
    main: {
      flex: 1,
      flexDirection: 'row',
      alignItems: 'center',
      padding: spacing.md,
    },
    text: { flex: 1, marginHorizontal: spacing.md },
    remove: {
      width: touch.min,
      height: touch.min,
      marginEnd: spacing.sm,
      alignItems: 'center',
      justifyContent: 'center',
    },
  }),
);
