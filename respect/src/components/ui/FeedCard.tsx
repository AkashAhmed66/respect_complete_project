import React from 'react';
import { Image, Pressable, StyleSheet, Text, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import { colors, fontSize, radius, spacing } from '../../theme';

interface Props {
  imageUri?: string;
  title: string;
  description?: string | null;
  date?: string;
  /** Show the "new" dot. */
  unread?: boolean;
  onPress: () => void;
}

const DESCRIPTION_LIMIT = 30;

/** A row in a content list (notice, tip, training, survey…). */
export const FeedCard = React.memo(function FeedCardRow({
  imageUri,
  title,
  description,
  date,
  unread,
  onPress,
}: Props) {
  const { t } = useTranslation();
  const shortDescription =
    description && description.length > DESCRIPTION_LIMIT
      ? `${description.slice(0, DESCRIPTION_LIMIT)}…`
      : description;

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={title}
      onPress={onPress}
      style={styles.card}
    >
      {imageUri ? (
        <Image style={styles.image} source={{ uri: imageUri }} />
      ) : (
        <View style={styles.image} />
      )}
      <View style={styles.texts}>
        <Text style={styles.title} numberOfLines={1}>
          {title}
        </Text>
        {shortDescription ? (
          <Text style={styles.description} numberOfLines={1}>
            {shortDescription}
          </Text>
        ) : null}
        <View style={styles.meta}>
          {date ? <Text style={styles.date}>{date}</Text> : null}
          {unread ? (
            <View style={styles.dot} accessibilityLabel={t('unread')} />
          ) : null}
        </View>
      </View>
    </Pressable>
  );
});

const styles = StyleSheet.create({
  card: {
    flexDirection: 'row',
    height: 70,
    marginVertical: 4,
    marginHorizontal: spacing.md,
    backgroundColor: colors.surface,
    borderRadius: 15,
    elevation: 3,
    shadowColor: '#000',
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
  },
  image: {
    height: 64,
    width: 90,
    margin: 3,
    borderRadius: 15,
    backgroundColor: colors.border,
  },
  texts: {
    flex: 1,
    marginLeft: 7,
    marginRight: spacing.sm,
    justifyContent: 'center',
  },
  title: { color: colors.text, fontSize: fontSize.small, fontWeight: '600' },
  description: { color: colors.text, fontSize: fontSize.caption },
  meta: { flexDirection: 'row', alignItems: 'center' },
  date: { color: colors.text, fontSize: fontSize.caption },
  dot: {
    height: 10,
    width: 10,
    borderRadius: radius.pill,
    backgroundColor: colors.danger,
    marginLeft: 10,
  },
});
