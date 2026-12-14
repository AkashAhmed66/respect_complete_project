import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  Image,
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Switch,
  Text,
  TextInput,
  View,
} from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Icon from 'react-native-vector-icons/Entypo';
import { createActionKey, ticketsApi, toApiError } from '../api';
import type { TicketStackParamList } from '../navigation/types';
import { colors, fontSize, radius, spacing } from '../theme';
import ChooseTopic from './ChooseTopic';
import { ScreenBackground } from './ui';
import { compressImage } from './ticket/compressImage';
import { useTicketImage } from './ticket/useTicketImage';

type Navigation = NativeStackNavigationProp<
  TicketStackParamList,
  'createTicket'
>;

export default function CreateTicket() {
  const { t } = useTranslation();
  const navigation = useNavigation<Navigation>();
  const { image, pickError, pick, clear } = useTicketImage();

  const [topic, setTopic] = useState('');
  const [title, setTitle] = useState('');
  const [details, setDetails] = useState('');
  const [anonymous, setAnonymous] = useState(false);
  const [topicOpen, setTopicOpen] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const mounted = useRef(true);
  // One idempotency key per create action; reused on retries of the same ticket, renewed on success.
  const actionKey = useRef(createActionKey()).current;

  useEffect(
    () => () => {
      mounted.current = false;
    },
    [],
  );

  useEffect(() => {
    if (pickError) {
      Alert.alert(t('ticketImagePickFailed'));
    }
  }, [pickError, t]);

  const handleSelectTopic = useCallback((key: string) => {
    setTopic(key);
    setTopicOpen(false);
  }, []);

  const handleSubmit = useCallback(async () => {
    const cleanTitle = title.trim();
    const cleanDetails = details.trim();
    if (submitting) {
      return;
    }
    if (!topic || !cleanTitle || !cleanDetails) {
      Alert.alert(t('ticketFormIncomplete'));
      return;
    }
    setSubmitting(true);
    try {
      const file = image
        ? {
            uri: await compressImage(image.uri),
            name: image.name,
            type: 'image/jpeg',
          }
        : null;
      const input = {
        topic,
        title: cleanTitle,
        details: cleanDetails,
        anonymous,
        image: file,
      };
      const fingerprint = JSON.stringify([
        topic,
        cleanTitle,
        cleanDetails,
        anonymous,
        image?.uri,
      ]);
      await ticketsApi.createTicket(input, actionKey.get(fingerprint));
      actionKey.reset();
      if (mounted.current) {
        navigation.replace('ticketSubmitSuccess');
      }
    } catch (e) {
      const { kind } = toApiError(e);
      Alert.alert(
        t(
          kind === 'network'
            ? 'networkError'
            : kind === 'validation'
            ? 'ticketFormIncomplete'
            : kind === 'rateLimited'
            ? 'tooManyAttempts'
            : 'ticketSubmitFailed',
        ),
      );
      if (mounted.current) {
        setSubmitting(false);
      }
    }
  }, [
    actionKey,
    anonymous,
    details,
    image,
    navigation,
    submitting,
    t,
    title,
    topic,
  ]);

  return (
    <ScreenBackground>
      <Modal
        visible={topicOpen}
        animationType="slide"
        onRequestClose={() => setTopicOpen(false)}
      >
        <ChooseTopic
          onSelect={handleSelectTopic}
          onClose={() => setTopicOpen(false)}
        />
      </Modal>
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          keyboardShouldPersistTaps="handled"
          contentContainerStyle={styles.content}
        >
          <View style={styles.anonymousRow}>
            <Text style={styles.anonymousLabel}>{t('ticketAnonymous')}</Text>
            <Switch
              value={anonymous}
              onValueChange={setAnonymous}
              accessibilityLabel={t('ticketAnonymous')}
              disabled={submitting}
            />
          </View>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={topic ? t(topic) : t('pleaseTopic')}
            onPress={() => setTopicOpen(true)}
            disabled={submitting}
            style={styles.topicButton}
          >
            <Text
              style={[styles.topicText, !topic && styles.placeholder]}
              numberOfLines={1}
            >
              {topic ? t(topic) : t('pleaseTopic')}
            </Text>
            <Icon name="chevron-small-right" size={30} color={colors.text} />
          </Pressable>
          <TextInput
            placeholder={t('pleaseTitle')}
            placeholderTextColor={colors.textMuted}
            value={title}
            onChangeText={setTitle}
            editable={!submitting}
            returnKeyType="next"
            maxLength={200}
            style={[styles.input, styles.titleInput]}
          />
          <TextInput
            placeholder={t('pleaseDetails')}
            placeholderTextColor={colors.textMuted}
            value={details}
            onChangeText={setDetails}
            editable={!submitting}
            multiline
            maxLength={4000}
            textAlignVertical="top"
            style={[styles.input, styles.detailsInput]}
          />
          <View style={styles.imageRow}>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel={t('ticketUploadImage')}
              onPress={pick}
              disabled={submitting}
              style={styles.imageButton}
            >
              <Image
                style={styles.thumb}
                source={require('../assets/images/add-photo.jpg')}
              />
              <Text style={styles.uploadLabel}>{t('ticketUploadImage')}</Text>
            </Pressable>
            {image ? (
              <View>
                <Image
                  style={styles.thumb}
                  source={{ uri: image.uri }}
                  accessibilityLabel={t('ticketAttachedImage')}
                />
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel={t('ticketRemoveImage')}
                  onPress={clear}
                  disabled={submitting}
                  hitSlop={8}
                  style={styles.removeImage}
                >
                  <Icon name="cross" size={18} color={colors.background} />
                </Pressable>
              </View>
            ) : null}
          </View>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel={t('submit')}
            accessibilityState={{ disabled: submitting, busy: submitting }}
            onPress={handleSubmit}
            disabled={submitting}
            style={[styles.submit, submitting && styles.submitDisabled]}
          >
            {submitting ? (
              <ActivityIndicator color={colors.background} />
            ) : (
              <Text style={styles.submitText}>{t('submit')}</Text>
            )}
          </Pressable>
        </ScrollView>
      </KeyboardAvoidingView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  content: { padding: spacing.md, paddingBottom: spacing.xl },
  anonymousRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: 'rgba(255, 0, 0, 0.3)',
    borderRadius: radius.lg,
    paddingVertical: spacing.sm,
    paddingHorizontal: spacing.lg,
    minHeight: 48,
  },
  anonymousLabel: {
    flex: 1,
    fontSize: fontSize.small,
    fontWeight: 'bold',
    color: colors.text,
    marginEnd: spacing.md,
  },
  topicButton: {
    flexDirection: 'row',
    alignItems: 'center',
    minHeight: 48,
    marginTop: spacing.md,
    paddingStart: spacing.md,
    paddingEnd: spacing.xs,
    backgroundColor: colors.background,
    borderRadius: radius.lg,
    borderWidth: 2,
    borderColor: 'rgba(0,0,0,0.04)',
  },
  topicText: {
    flex: 1,
    color: colors.text,
    fontWeight: 'bold',
    fontSize: fontSize.small,
  },
  placeholder: { color: colors.textMuted },
  input: {
    color: colors.text,
    backgroundColor: colors.background,
    borderRadius: radius.lg,
    elevation: 3,
    shadowColor: colors.text,
    shadowOpacity: 0.1,
    shadowRadius: 3.5,
    paddingHorizontal: spacing.md,
    fontSize: fontSize.small,
  },
  titleInput: { minHeight: 48, marginTop: spacing.md },
  detailsInput: {
    minHeight: 200,
    marginTop: spacing.md,
    paddingTop: spacing.md,
  },
  imageRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    marginTop: spacing.md,
  },
  imageButton: { alignItems: 'center', minHeight: 44, marginEnd: spacing.lg },
  uploadLabel: { color: colors.text, fontWeight: 'bold' },
  thumb: { height: 80, width: 80, borderRadius: radius.sm },
  removeImage: {
    position: 'absolute',
    top: -spacing.sm,
    end: -spacing.sm,
    width: 24,
    height: 24,
    borderRadius: radius.pill,
    backgroundColor: colors.danger,
    alignItems: 'center',
    justifyContent: 'center',
  },
  submit: {
    minHeight: 48,
    marginTop: spacing.lg,
    backgroundColor: colors.primary,
    borderRadius: radius.md,
    alignItems: 'center',
    justifyContent: 'center',
  },
  submitDisabled: { opacity: 0.6 },
  submitText: {
    color: colors.background,
    fontSize: fontSize.body,
    fontWeight: 'bold',
  },
});
