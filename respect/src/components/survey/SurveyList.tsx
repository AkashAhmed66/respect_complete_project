import React, { useMemo } from 'react';
import { RefreshControl, ScrollView, StyleSheet, View } from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialCommunityIcons';
import {
  EmptyState,
  ErrorState,
  FeedCard,
  FeedList,
  FeedSkeleton,
  SavedNote,
  ScreenBackground,
} from '../ui';
import { ListHeader } from './ListHeader';
import { SuperAdminChip } from '../content/SuperAdminChip';
import { colors, spacing } from '../../theme';
import { formatApiDate } from '../../utils/date';
import type { ImageRequireSource } from 'react-native';
import type { FeedStatus } from '../../hooks/useFeed';

interface Item {
  id: number;
  title: string;
  publishedAt: string;
  imageUrl: string | null;
  fromSuperAdmin?: boolean;
  seen: boolean;
}

interface Feed<T extends Item> {
  items: T[];
  status: FeedStatus;
  refreshing: boolean;
  loadingMore: boolean;
  refresh: () => void;
  retry: () => void;
  loadMore: () => void;
  offline: boolean;
}

interface Props<T extends Item> {
  feed: Feed<T>;
  accent: string;
  fallbackIcon: string;
  /** The survey type's default picture, shown when an item has none or it fails to load. */
  fallbackImage?: ImageRequireSource;
  emptyIcon: string;
  emptyMessage: string;
  emptyHint: string;
  onOpen: (item: T) => void;
}

/** A quiz / survey list: "N to do" header, unread rows for open items, a check on finished ones. */
export function SurveyList<T extends Item>({
  feed,
  accent,
  fallbackIcon,
  fallbackImage,
  emptyIcon,
  emptyMessage,
  emptyHint,
  onOpen,
}: Props<T>) {
  const { t } = useTranslation();
  const todoCount = feed.items.filter(item => !item.seen).length;
  const header = useMemo(
    () => (
      <>
        <SavedNote visible={feed.offline} />
        {todoCount > 0 ? (
          <ListHeader todoCount={todoCount} accent={accent} />
        ) : null}
      </>
    ),
    [todoCount, accent, feed.offline],
  );

  if (feed.status === 'loading') {
    return (
      <ScreenBackground>
        <FeedSkeleton />
      </ScreenBackground>
    );
  }
  if (feed.status === 'error') {
    return (
      <ScreenBackground>
        <ErrorState onRetry={feed.retry} />
      </ScreenBackground>
    );
  }
  if (feed.items.length === 0) {
    return (
      <ScreenBackground>
        <ScrollView
          contentContainerStyle={styles.empty}
          refreshControl={
            <RefreshControl
              refreshing={feed.refreshing}
              onRefresh={feed.refresh}
            />
          }
        >
          <EmptyState
            icon={emptyIcon}
            message={emptyMessage}
            hint={emptyHint}
          />
        </ScrollView>
      </ScreenBackground>
    );
  }

  return (
    <ScreenBackground>
      <FeedList
        feed={feed}
        header={header}
        renderItem={item => (
          <View>
            <FeedCard
              imageUri={item.imageUrl ?? undefined}
              title={item.title}
              date={formatApiDate(item.publishedAt)}
              unread={!item.seen}
              accent={accent}
              fallbackIcon={fallbackIcon}
              fallbackImage={fallbackImage}
              onPress={() => onOpen(item)}
            />
            {item.fromSuperAdmin ? (
              <View style={styles.sender}>
                <SuperAdminChip />
              </View>
            ) : null}
            {item.seen ? (
              <View style={styles.done} pointerEvents="none">
                <Icon
                  name="check-circle"
                  size={22}
                  color={colors.success}
                  accessibilityLabel={t('done')}
                />
              </View>
            ) : null}
          </View>
        )}
      />
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  empty: { flexGrow: 1 },
  sender: { marginHorizontal: spacing.xl, marginBottom: spacing.xs },
  done: {
    position: 'absolute',
    end: spacing.xl + spacing.sm,
    bottom: spacing.md + spacing.xs,
  },
});
