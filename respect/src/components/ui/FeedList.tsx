import React from 'react';
import {
  ActivityIndicator,
  FlatList,
  RefreshControl,
  StyleSheet,
  View,
} from 'react-native';
import { EmptyState, ErrorState } from './StateViews';
import { FeedSkeleton } from './Skeleton';
import { colors, spacing } from '../../theme';
import type { FeedStatus } from '../../hooks/useFeed';
import type { FeedBase } from '../../types/models';

interface FeedState<T extends FeedBase> {
  items: T[];
  status: FeedStatus;
  refreshing: boolean;
  loadingMore: boolean;
  refresh: () => void;
  retry: () => void;
  loadMore: () => void;
}

interface Props<T extends FeedBase> {
  feed: FeedState<T>;
  renderItem: (item: T) => React.ReactElement;
  emptyText?: string;
  /** Rendered above the list (e.g. a "Recents" header). */
  header?: React.ReactElement | null;
}

/**
 * A pull-to-refresh, infinite-scroll list with loading / error / empty states,
 * driven by the result of `useFeed`.
 */
export function FeedList<T extends FeedBase>({
  feed,
  renderItem,
  emptyText,
  header,
}: Props<T>) {
  if (feed.status === 'loading') {
    return <FeedSkeleton />;
  }
  if (feed.status === 'error') {
    return <ErrorState onRetry={feed.retry} />;
  }

  return (
    <FlatList
      data={feed.items}
      keyExtractor={item => String(item.id)}
      renderItem={({ item }) => renderItem(item)}
      ListHeaderComponent={header}
      ListEmptyComponent={<EmptyState message={emptyText} />}
      refreshControl={
        <RefreshControl refreshing={feed.refreshing} onRefresh={feed.refresh} />
      }
      onEndReached={feed.loadMore}
      onEndReachedThreshold={0.4}
      ListFooterComponent={
        feed.loadingMore ? (
          <View style={styles.footer}>
            <ActivityIndicator size="small" color={colors.primary} />
          </View>
        ) : null
      }
      contentContainerStyle={
        feed.items.length === 0 ? styles.emptyContent : styles.content
      }
    />
  );
}

const styles = StyleSheet.create({
  content: { paddingVertical: spacing.sm },
  emptyContent: { flexGrow: 1 },
  footer: { padding: spacing.md, alignItems: 'center' },
});
