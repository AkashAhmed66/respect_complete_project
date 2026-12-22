import React, { useCallback, useMemo, useRef, useState } from 'react';
import {
  FlatList,
  KeyboardAvoidingView,
  Platform,
  StyleSheet,
  View,
} from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { Banner, ErrorState, ScreenBackground } from '../components/ui';
import ChatSkeleton from '../components/ticket/ChatSkeleton';
import Composer from '../components/ticket/Composer';
import DateSeparator from '../components/ticket/DateSeparator';
import MessageBubble from '../components/ticket/MessageBubble';
import TicketHeader from '../components/ticket/TicketHeader';
import {
  groupMessagesByDay,
  type ChatItem,
} from '../components/ticket/ticketLogic';
import { useTicketChat } from '../components/ticket/useTicketChat';
import { useClearBadgeWhileFocused } from '../hooks/useClearBadgeWhileFocused';
import { usePushRefresh } from '../hooks/usePushRefresh';
import type { TicketStackParamList } from '../navigation/types';
import type { TicketMessage } from '../types/models';
import { spacing } from '../theme';

type Props = NativeStackScreenProps<TicketStackParamList, 'ViewTicketScreen'>;

export default function ViewTicketScreen({ route }: Props) {
  const { t } = useTranslation();
  const {
    ticket,
    messages,
    loading,
    loadError,
    sending,
    closed,
    reload,
    syncFromPush,
    send,
  } = useTicketChat(route.params);
  const [reply, setReply] = useState('');
  const [sendError, setSendError] = useState<string | null>(null);
  const listRef = useRef<FlatList<ChatItem>>(null);

  // The factory's reply, edit, deletion or closing arrives as a push: keep asking until the chat shows it.
  usePushRefresh(event => {
    syncFromPush(event);
  });
  // Replies that arrive while the chat is open are read: they must not leave a grievance badge behind.
  useClearBadgeWhileFocused('ticket');

  const byId = useMemo(
    () => new Map<string, TicketMessage>(messages.map(m => [String(m.id), m])),
    [messages],
  );
  const items = useMemo(() => groupMessagesByDay(messages), [messages]);
  const text = reply.trim();
  const canSend = text.length > 0 && !sending;

  const handleSend = useCallback(async () => {
    if (!canSend) {
      return;
    }
    setSendError(null);
    const result = await send(text);
    if (result === true) {
      setReply('');
    } else if (result.code === 'ticket_closed') {
      // The composer is replaced by the closed notice.
    } else {
      setSendError(
        t(
          result.kind === 'network'
            ? 'networkError'
            : result.kind === 'rateLimited'
            ? 'tooManyAttempts'
            : 'ticketSendFailed',
        ),
      );
    }
  }, [canSend, send, t, text]);

  if (loading) {
    return (
      <ScreenBackground>
        <ChatSkeleton />
      </ScreenBackground>
    );
  }
  if (loadError && messages.length === 0) {
    return (
      <ScreenBackground>
        <ErrorState
          message={
            loadError === 'network' ? t('networkError') : t('errorLoading')
          }
          onRetry={reload}
        />
      </ScreenBackground>
    );
  }

  return (
    <ScreenBackground>
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <FlatList
          ref={listRef}
          data={items}
          keyExtractor={item => item.key}
          keyboardShouldPersistTaps="handled"
          contentContainerStyle={styles.list}
          ListHeaderComponent={<TicketHeader ticket={ticket} />}
          onContentSizeChange={() =>
            listRef.current?.scrollToEnd({ animated: true })
          }
          renderItem={({ item }) =>
            item.type === 'separator' ? (
              <DateSeparator date={item.date} />
            ) : (
              <MessageBubble
                message={item.message}
                replyTo={
                  item.message.replyToId != null
                    ? byId.get(String(item.message.replyToId))
                    : undefined
                }
                // The first team message of a worker's own grievance is the standard "we are addressing it" text; one the
                // Super Admin opened says what it says.
                showAutoReply={
                  !ticket?.fromSuperAdmin &&
                  item.message.id === messages[0]?.id &&
                  item.message.sender === 'admin'
                }
              />
            )
          }
        />
        {closed ? (
          <View style={styles.closed}>
            <Banner kind="info" message={t('ticketClosedNotice')} />
          </View>
        ) : (
          <Composer
            value={reply}
            sending={sending}
            error={sendError}
            onChange={setReply}
            onSend={handleSend}
          />
        )}
      </KeyboardAvoidingView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  list: { padding: spacing.lg, paddingBottom: spacing.lg },
  closed: { padding: spacing.md },
});
