import React, { useCallback, useRef } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Image,
  Pressable,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useFocusEffect, useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { ticketsApi } from '../api';
import AllTickets from '../components/AllTickets';
import { ErrorState, ScreenBackground, ScreenLoader } from '../components/ui';
import { useNotificationCounts } from '../context/NotificationCountsContext';
import { useFeed } from '../hooks/useFeed';
import type { TicketStackParamList } from '../navigation/types';
import type { Ticket } from '../types/models';
import { colors, fontSize, radius, spacing } from '../theme';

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

  if (status === 'loading') {
    return (
      <ScreenBackground>
        <ScreenLoader />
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

  return (
    <ScreenBackground>
      <FlatList
        data={items}
        keyExtractor={ticket => String(ticket.id)}
        renderItem={({ item }) => (
          <AllTickets ticket={item} onPress={openTicket} />
        )}
        refreshing={refreshing}
        onRefresh={refresh}
        onEndReached={loadMore}
        onEndReachedThreshold={0.4}
        ListFooterComponent={
          loadingMore ? (
            <View style={styles.footer}>
              <ActivityIndicator size="small" color={colors.primary} />
            </View>
          ) : null
        }
        contentContainerStyle={styles.list}
        ListHeaderComponent={
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={t('ticketNew')}
            style={styles.add}
            onPress={() => navigation.navigate('createTicket')}
          >
            <Image
              source={require('../assets/images/AddGreivance.jpg')}
              style={styles.addImage}
            />
            <Text style={styles.addText}>{t('logGriv')}</Text>
          </Pressable>
        }
      />
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  list: { padding: spacing.md, paddingBottom: spacing.xl },
  add: {
    minHeight: 150,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.surface,
    borderRadius: radius.lg,
    padding: spacing.md,
    elevation: 3,
    shadowColor: colors.text,
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
    marginBottom: spacing.sm,
  },
  footer: { padding: spacing.md, alignItems: 'center' },
  addImage: { height: 65, width: 65, marginBottom: spacing.md },
  addText: {
    color: colors.text,
    fontSize: fontSize.small,
    fontWeight: 'bold',
    textAlign: 'center',
  },
});
