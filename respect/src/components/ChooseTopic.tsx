import React from 'react';
import {
  FlatList,
  Image,
  Pressable,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/FontAwesome6';
import { ScreenBackground } from './ui';
import { TICKET_TOPICS, type TicketTopic } from './ticket/topics';
import { colors, fontSize, radius, spacing } from '../theme';

interface Props {
  onSelect: (topicKey: string) => void;
  onClose: () => void;
}

const TopicRow = React.memo(function Row({
  topic,
  onSelect,
}: {
  topic: TicketTopic;
  onSelect: (topicKey: string) => void;
}) {
  const { t } = useTranslation();
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={t(topic.key)}
      style={styles.row}
      onPress={() => onSelect(topic.key)}
    >
      <Image style={styles.image} source={topic.image} />
      <Text style={styles.label}>{t(topic.key)}</Text>
    </Pressable>
  );
});

/** Full-screen topic picker; rendered inside a `Modal` by CreateTicket. */
export default function ChooseTopic({ onSelect, onClose }: Props) {
  const { t } = useTranslation();
  return (
    <ScreenBackground>
      <View style={styles.header}>
        <Pressable
          accessibilityRole="button"
          accessibilityLabel={t('ticketClose')}
          hitSlop={8}
          style={styles.back}
          onPress={onClose}
        >
          <Icon name="arrow-left" size={19} color={colors.text} />
        </Pressable>
        <Text style={styles.headerText}>{t('GrievancesCategory')}</Text>
      </View>
      <FlatList
        data={TICKET_TOPICS}
        keyExtractor={topic => topic.key}
        contentContainerStyle={styles.list}
        renderItem={({ item }) => <TopicRow topic={item} onSelect={onSelect} />}
      />
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  header: {
    minHeight: 55,
    backgroundColor: colors.background,
    alignItems: 'center',
    justifyContent: 'center',
    elevation: 3,
  },
  back: {
    position: 'absolute',
    start: spacing.sm,
    minWidth: 44,
    minHeight: 44,
    alignItems: 'center',
    justifyContent: 'center',
  },
  headerText: {
    fontSize: fontSize.title,
    fontWeight: 'bold',
    color: colors.text,
    paddingHorizontal: 56,
    textAlign: 'center',
  },
  list: { padding: spacing.md, paddingTop: 0 },
  row: {
    minHeight: 90,
    alignItems: 'center',
    backgroundColor: colors.background,
    marginTop: spacing.md,
    flexDirection: 'row',
    elevation: 3,
    borderRadius: radius.lg,
    paddingVertical: spacing.sm,
    paddingStart: spacing.lg,
    paddingEnd: spacing.md,
  },
  image: { height: 70, width: 70, borderRadius: radius.pill },
  label: {
    flex: 1,
    fontSize: fontSize.title,
    marginStart: spacing.md,
    color: colors.text,
  },
});
