import React, { useCallback, useRef } from 'react';
import {
  ActivityIndicator,
  FlatList,
  RefreshControl,
  StyleSheet,
  View,
} from 'react-native';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { ticketsApi } from '../api';
import AllTickets from '../components/AllTickets';
import {
  Button,
  EmptyState,
  ErrorState,
  FeedSkeleton,
  ScreenBackground,
  SavedNote,
} from '../components/ui';
import { useClearBadgeWhileFocused } from '../hooks/useClearBadgeWhileFocused';
import { useFeed } from '../hooks/useFeed';
import { pushedItemId, type PushEvent } from '../services/pushEvents';
import type { TicketStackParamList } from '../navigation/types';
import type { Ticket } from '../types/models';
import { colors, shadow, spacing, touch } from '../theme';

type Navigation = NativeStackNavigationProp<TicketStackParamList, 'ticket'>;

/** Only pushes about a grievance conversation concern this list. */
const PUSH_SCREENS = ['ViewTicketScreen'] as const;

/**
 * Has the list caught up with the push? The pushed ticket must be there, and for "closed" it must show as closed
 * (the push can arrive before the API serves the new status).
 */
function ticketIsUpToDate(tickets: Ticket[], event: PushEvent): boolean {
  const id = pushedItemId(event);
  if (id === undefined) {
    return true;
  }
  const ticket = tickets.find(item => String(item.id) === id);
  if (!ticket) {
    return false;
  }
  return event.event === 'closed' ? ticket.status === 'closed' : true;
}

export default function Tickets() {
  const { t } = useTranslation();
  const navigation = useNavigation<Navigation>();
  // The tab bar clears the badge when the tab opens; this also clears it when a reply arrives while the list is open.
  useClearBadgeWhileFocused('ticket', { skipFirstOpen: true });
  // Cursor-paginated by the server (newest first). A push about a conversation (a reply, the ticket closing)
  // refreshes it, again and again until the list shows the change; so does coming back to the app.
  const feed = useFeed<Ticket>({
    fetchPage: ticketsApi.fetchTickets,
    pushScreens: PUSH_SCREENS,
    isSynced: ticketIsUpToDate,
    cacheKey: ticketsApi.TICKETS_PAGE_KEY,
  });
  const {
    status,
    items,
    refreshing,
    loadingMore,
    refresh,
    retry,
    reload,
    loadMore,
  } = feed;
  const firstFocus = useRef(true);

  useFocusEffect(
    useCallback(() => {
      // The first focus is covered by the initial load; later ones pick up a new ticket.
      if (firstFocus.current) {
        firstFocus.current = false;
      } else {
        reload();
      }
    }, [reload]),
  );

  const openTicket = useCallback(
    (ticket: Ticket) => navigation.navigate('ViewTicketScreen', ticket),
    [navigation],
  );
  const report = useCallback(
    () => navigation.navigate('createTicket'),
    [navigation],
  );

  if (status === 'loading') {
    return (
      <ScreenBackground>
        <FeedSkeleton />
      </ScreenBackground>
    );
  }

  if (status === 'error') {
    return (
      <ScreenBackground>
        <ErrorState onRetry={retry} />
      </ScreenBackground>
    );
  }

  const empty = items.length === 0;
  return (
    <ScreenBackground>
      <FlatList
        data={items}
        keyExtractor={ticket => String(ticket.id)}
        renderItem={({ item }) => (
          <AllTickets ticket={item} onPress={openTicket} />
        )}
        refreshControl={
          <RefreshControl refreshing={refreshing} onRefresh={refresh} />
        }
        onEndReached={loadMore}
        onEndReachedThreshold={0.4}
        ListHeaderComponent={<SavedNote visible={feed.offline} />}
        ListEmptyComponent={
          <EmptyState
            icon="shield-account"
            message={t('ticketsEmpty')}
            hint={t('ticketsEmptyHint')}
            actionLabel={t('tellUsProblem')}
            onAction={report}
          />
        }
        ListFooterComponent={
          loadingMore ? (
            <View style={styles.footer}>
              <ActivityIndicator size="small" color={colors.primary} />
            </View>
          ) : null
        }
        contentContainerStyle={empty ? styles.emptyList : styles.list}
      />
      {empty ? null : (
        <View style={styles.floating} pointerEvents="box-none">
          <Button
            variant="danger"
            icon="message-alert"
            title={t('tellUsProblem')}
            onPress={report}
            style={shadow.raised}
          />
        </View>
      )}
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  list: {
    paddingTop: spacing.sm,
    paddingBottom: touch.primary + spacing.xl * 2,
  },
  emptyList: { flexGrow: 1 },
  footer: { padding: spacing.md, alignItems: 'center' },
  floating: {
    position: 'absolute',
    start: spacing.lg,
    end: spacing.lg,
    bottom: spacing.lg,
  },
});
