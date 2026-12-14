import React from 'react';
import {
  Image,
  Pressable,
  StyleSheet,
  Text,
  View,
  type ImageSourcePropType,
} from 'react-native';
import AIcon from 'react-native-vector-icons/AntDesign';
import { colors, fontSize, spacing } from '../../theme';

interface Props {
  icon: ImageSourcePropType;
  label: string;
  onPress?: () => void;
  /** Right-aligned secondary text (e.g. the current language). */
  value?: string;
  badge?: number;
  showChevron?: boolean;
}

/** A tappable row used by the "More" and "Settings" menus. */
export const MenuRow = React.memo(function MenuRowInner({
  icon,
  label,
  onPress,
  value,
  badge,
  showChevron = true,
}: Props) {
  return (
    <Pressable
      style={styles.row}
      onPress={onPress}
      disabled={!onPress}
      accessibilityRole={onPress ? 'button' : 'text'}
      accessibilityLabel={[label, badge || value].filter(Boolean).join(', ')}
    >
      <Image source={icon} style={styles.icon} />
      <Text style={styles.label} numberOfLines={2}>
        {label}
      </Text>
      {badge ? (
        <View style={styles.badge}>
          <Text style={styles.badgeText}>{badge}</Text>
        </View>
      ) : null}
      <View style={styles.spacer} />
      {value ? <Text style={styles.value}>{value}</Text> : null}
      {showChevron ? (
        <View style={styles.chevron}>
          <AIcon name="right" size={15} color={colors.text} />
        </View>
      ) : null}
    </Pressable>
  );
});

const styles = StyleSheet.create({
  row: {
    flexDirection: 'row',
    alignItems: 'center',
    minHeight: 56,
    padding: spacing.md,
    backgroundColor: '#f9f9f9',
    borderRadius: 15,
    marginVertical: spacing.xs,
    width: '95%',
    elevation: 3,
    shadowColor: colors.text,
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
  },
  icon: { height: 30, width: 30 },
  label: {
    flexShrink: 1,
    fontSize: fontSize.body,
    fontWeight: 'bold',
    color: colors.text,
    marginStart: spacing.md,
  },
  badge: {
    marginStart: spacing.sm,
    backgroundColor: 'red',
    borderRadius: 12,
    paddingHorizontal: 6,
    paddingVertical: 2,
  },
  badgeText: {
    color: colors.background,
    fontSize: fontSize.caption,
    fontWeight: 'bold',
  },
  spacer: { flex: 1 },
  value: {
    color: colors.text,
    fontSize: fontSize.small,
    marginHorizontal: spacing.sm,
  },
  chevron: {
    padding: 5,
    borderRadius: 50,
    borderWidth: 2,
    borderColor: colors.text,
  },
});
