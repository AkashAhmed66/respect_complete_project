import React from 'react';
import { RefreshControl, ScrollView, StyleSheet } from 'react-native';
import { EmptyState, FeedList, SavedNote } from '../ui';
import { UnreadSummary } from './UnreadSummary';
import { countUnread } from './contentHelpers';
import type { useFeed } from '../../hooks/useFeed';
import type { FeedBase } from '../../types/models';

interface Props<T extends FeedBase> {
  feed: ReturnType<typeof useFeed<T>>;
  renderItem: (item: T) => React.ReactElement;
  /** The feature colour and icon. */
  accent: string;
  icon: string;
  emptyMessage: string;
  emptyHint: string;
}

/** A notice / tip / training list: "N new" summary, rows, and an inviting empty state. */
export function ContentList<T extends FeedBase>({
  feed,
  renderItem,
  accent,
  icon,
  emptyMessage,
  emptyHint,
}: Props<T>) {
  if (feed.status === 'ready' && feed.items.length === 0) {
    return (
      <ScrollView
        contentContainerStyle={styles.empty}
        refreshControl={
          <RefreshControl
            refreshing={feed.refreshing}
            onRefresh={feed.refresh}
          />
        }
      >
        <EmptyState icon={icon} message={emptyMessage} hint={emptyHint} />
      </ScrollView>
    );
  }
  return (
    <FeedList
      feed={feed}
      renderItem={renderItem}
      header={
        <>
          <SavedNote visible={feed.offline} />
          <UnreadSummary
            count={countUnread(feed.items)}
            accent={accent}
            icon={icon}
          />
        </>
      }
    />
  );
}

const styles = StyleSheet.create({
  empty: { flexGrow: 1 },
});
