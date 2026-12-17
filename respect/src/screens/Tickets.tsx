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
} from '../components/ui';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import { useFeed } from '../hooks/useFeed';
import type { TicketStackParamList } from '../navigation/types';
import type { Ticket } from '../types/models';
import { colors, shadow, spacing, touch } from '../theme';

type Navigation = NativeStackNavigationProp<TicketStackParamList, 'ticket'>;

export default function Tickets() {
  const { t } = useTranslation();
  const navigation = useNavigation<Navigation>();
  const { flush } = useNotificationCounts();
  // Cursor-paginated by the server (newest first); live refresh on push is built into useFeed.
  const feed = useFeed<Ticket>({ fetchPage: ticketsApi.fetchTickets });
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
      flush('ticket');
    }, [reload, flush]),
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
