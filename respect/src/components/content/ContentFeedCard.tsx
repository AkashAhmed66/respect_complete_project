import React, { useCallback } from 'react';
import { FeedCard } from '../ui';
import { formatApiDate } from '../../utils/date';
import type { FactoryContent } from '../../types/models';

interface Props<T extends FactoryContent> {
  item: T;
  onOpen: (item: T) => void;
}

function ContentFeedCardBase<T extends FactoryContent>({
  item,
  onOpen,
}: Props<T>) {
  const onPress = useCallback(() => onOpen(item), [onOpen, item]);
  return (
    <FeedCard
      imageUri={item.imageUrl ?? undefined}
      title={item.title}
      description={item.description}
      date={formatApiDate(item.publishedAt)}
      unread={!item.seen}
      onPress={onPress}
    />
  );
}

/** A feed row for any content type; `onOpen` should be stable so rows stay memoised. */
export const ContentFeedCard = React.memo(
  ContentFeedCardBase,
) as typeof ContentFeedCardBase;
