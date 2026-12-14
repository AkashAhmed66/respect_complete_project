import React, { useCallback, useMemo, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  FlatList,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/MaterialIcons';
import { ErrorState, ScreenBackground, ScreenLoader } from '../components/ui';
import MessageBubble from '../components/ticket/MessageBubble';
import TicketHeader from '../components/ticket/TicketHeader';
import { useTicketChat } from '../components/ticket/useTicketChat';
import { usePushRefresh } from '../hooks/usePushRefresh';
import type { TicketStackParamList } from '../navigation/types';
import type { TicketMessage } from '../types/models';
import { colors, radius, spacing } from '../theme';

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
    poll,
    send,
  } = useTicketChat(route.params);
  const [reply, setReply] = useState('');
  const listRef = useRef<FlatList<TicketMessage>>(null);

  // A push means something new arrived: append only the messages after the last one we have.
  usePushRefresh(() => {
    poll();
  });

  const byId = useMemo(
    () => new Map(messages.map(m => [String(m.id), m])),
    [messages],
  );
  const text = reply.trim();
  const canSend = text.length > 0 && !sending;

  const handleSend = useCallback(async () => {
    if (!canSend) {
      return;
    }
    const result = await send(text);
    if (result === true) {
      setReply('');
    } else if (result.code === 'ticket_closed') {
      // The composer is replaced by the closed notice.
    } else if (result.kind === 'network') {
      Alert.alert(t('networkError'));
    } else {
      Alert.alert(
        t(
          result.kind === 'rateLimited'
            ? 'tooManyAttempts'
            : 'ticketSendFailed',
        ),
      );
    }
  }, [canSend, send, t, text]);

  if (loading) {
    return (
      <ScreenBackground>
        <ScreenLoader />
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
          data={messages}
          keyExtractor={m => String(m.id)}
          keyboardShouldPersistTaps="handled"
          contentContainerStyle={styles.list}
          ListHeaderComponent={<TicketHeader ticket={ticket} />}
          onContentSizeChange={() =>
            listRef.current?.scrollToEnd({ animated: true })
          }
          renderItem={({ item, index }) => (
            <MessageBubble
              message={item}
              replyTo={
                item.replyToId != null
                  ? byId.get(String(item.replyToId))
                  : undefined
              }
              showAutoReply={index === 0 && item.sender === 'admin'}
            />
          )}
        />
        {closed ? (
          <Text style={styles.closed}>{t('ticketClosedNotice')}</Text>
        ) : (
          <View style={styles.composer}>
            <TextInput
              placeholder={t('response')}
              placeholderTextColor="rgba(0,0,0,0.5)"
              value={reply}
              onChangeText={setReply}
              editable={!sending}
              multiline
              maxLength={1000}
              style={styles.input}
            />
            <Pressable
              accessibilityRole="button"
              accessibilityLabel={t('ticketSend')}
              accessibilityState={{ disabled: !canSend, busy: sending }}
              disabled={!canSend}
              onPress={handleSend}
              style={[styles.send, !canSend && styles.sendDisabled]}
            >
              {sending ? (
                <ActivityIndicator color={colors.background} />
              ) : (
                <Icon name="send" size={20} color={colors.background} />
              )}
            </Pressable>
          </View>
        )}
      </KeyboardAvoidingView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  list: { padding: spacing.sm, paddingBottom: spacing.lg },
  composer: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    padding: spacing.sm,
    backgroundColor: '#b9c7f4',
  },
  input: {
    flex: 1,
    minHeight: 44,
    maxHeight: 120,
    paddingHorizontal: spacing.md,
    borderWidth: 1,
    borderColor: 'gray',
    borderRadius: radius.sm,
    marginEnd: spacing.sm,
    backgroundColor: '#e2e9ff',
    color: colors.text,
  },
  send: {
    width: 48,
    height: 44,
    borderRadius: radius.sm,
    backgroundColor: '#4940db',
    alignItems: 'center',
    justifyContent: 'center',
  },
  sendDisabled: { opacity: 0.5 },
  closed: {
    padding: spacing.md,
    textAlign: 'center',
    color: colors.text,
    backgroundColor: '#b9c7f4',
  },
});
