import React, { useCallback } from 'react';
import { StyleSheet, View } from 'react-native';
import type { ImageRequireSource } from 'react-native';
import { FeedCard } from '../ui';
import { CategoryChip } from './CategoryChip';
import { formatApiDate } from '../../utils/date';
import { spacing } from '../../theme';
import type { FactoryContent } from '../../types/models';

interface Props<T extends FactoryContent> {
  item: T;
  onOpen: (item: T) => void;
  /** The feature colour. */
  accent: string;
  fallbackIcon: string;
  /** The content type's default picture. */
  fallbackImage?: ImageRequireSource;
  /** Translated category (tips only). */
  category?: string;
}

function ContentFeedCardBase<T extends FactoryContent>({
  item,
  onOpen,
  accent,
  fallbackIcon,
  fallbackImage,
  category,
}: Props<T>) {
  const onPress = useCallback(() => onOpen(item), [onOpen, item]);
  return (
    <View>
      <FeedCard
        imageUri={item.imageUrl ?? undefined}
        title={item.title}
        description={item.description}
        date={formatApiDate(item.publishedAt)}
        unread={!item.seen}
        accent={accent}
        fallbackIcon={fallbackIcon}
        fallbackImage={fallbackImage}
        onPress={onPress}
      />
      {category ? (
        <View style={styles.category}>
          <CategoryChip label={category} />
        </View>
      ) : null}
    </View>
  );
}

/** A feed row for any content type; `onOpen` should be stable so rows stay memoised. */
export const ContentFeedCard = React.memo(
  ContentFeedCardBase,
) as typeof ContentFeedCardBase;

const styles = StyleSheet.create({
  category: { marginHorizontal: spacing.xl, marginBottom: spacing.xs },
});
