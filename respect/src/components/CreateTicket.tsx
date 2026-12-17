import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  BackHandler,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  View,
} from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { createActionKey, ticketsApi, toApiError } from '../api';
import type { TicketStackParamList } from '../navigation/types';
import { colors, spacing } from '../theme';
import ChooseTopic from './ChooseTopic';
import { AppText, Button, ScreenBackground, StitchProgress } from './ui';
import DetailsStep from './ticket/DetailsStep';
import { compressImage } from './ticket/compressImage';
import { canLeaveStep, jpegName, validateDetails } from './ticket/ticketLogic';
import { useTicketImage } from './ticket/useTicketImage';

type Navigation = NativeStackNavigationProp<
  TicketStackParamList,
  'createTicket'
>;

const TOTAL_STEPS = 3;
// Long enough to see the chosen tile, short enough not to feel slow.
const ADVANCE_DELAY_MS = 280;

/** The report wizard: step 1 category, step 2 details; step 3 is the `ticketSubmitSuccess` route. */
export default function CreateTicket() {
  const { t } = useTranslation();
  const navigation = useNavigation<Navigation>();
  const { image, pickError, pick, clear } = useTicketImage();

  const [step, setStep] = useState<1 | 2>(1);
  const [topic, setTopic] = useState('');
  const [title, setTitle] = useState('');
  const [details, setDetails] = useState('');
  const [anonymous, setAnonymous] = useState(false);
  const [attempted, setAttempted] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [banner, setBanner] = useState<string | null>(null);
  const mounted = useRef(true);
  const advanceTimer = useRef<ReturnType<typeof setTimeout> | undefined>(
    undefined,
  );
  // One idempotency key per create action; reused on retries of the same ticket, renewed on success.
  const actionKey = useRef(createActionKey()).current;

  useEffect(
    () => () => {
      mounted.current = false;
      if (advanceTimer.current) {
        clearTimeout(advanceTimer.current);
      }
    },
    [],
  );

  const goBack = useCallback(() => {
    if (step === 2 && !submitting) {
      setBanner(null);
      setStep(1);
    } else if (step === 1) {
      navigation.goBack();
    }
  }, [navigation, step, submitting]);

  useEffect(() => {
    if (step !== 2) {
      return undefined;
    }
    const sub = BackHandler.addEventListener('hardwareBackPress', () => {
      goBack();
      return true;
    });
    return () => sub.remove();
  }, [goBack, step]);

  const handleSelectTopic = useCallback((key: string) => {
    setTopic(key);
    if (advanceTimer.current) {
      clearTimeout(advanceTimer.current);
    }
    advanceTimer.current = setTimeout(() => setStep(2), ADVANCE_DELAY_MS);
  }, []);

  const errors = attempted ? validateDetails(title, details) : {};
  const pickMessage = pickError ? t('ticketImagePickFailed') : null;

  const handleSubmit = useCallback(async () => {
    if (submitting) {
      return;
    }
    setAttempted(true);
    if (!canLeaveStep(2, topic, title, details)) {
      return;
    }
    const cleanTitle = title.trim();
    const cleanDetails = details.trim();
    setBanner(null);
    setSubmitting(true);
    try {
      // Kept as plain statements: Hermes mis-evaluates an `await` inside a conditional object
      // literal (`image ? { uri: await … } : null` came out as the number 0), which silently
      // dropped the photo and sent the report as JSON without it.
      let file: { uri: string; name: string; type: string } | null = null;
      if (image) {
        const uri = await compressImage(image.uri);
        file = { uri, name: jpegName(image.name), type: 'image/jpeg' };
      }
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
      const ticket = await ticketsApi.createTicket(
        input,
        actionKey.get(fingerprint),
      );
      actionKey.reset();
      if (mounted.current) {
        navigation.replace('ticketSubmitSuccess', { number: ticket.number });
      }
    } catch (e) {
      const error = toApiError(e);
      const { kind } = error;
      // The server refused the photo (wrong type, too large for the web server): say so, rather
      // than suggesting the form is incomplete.
      const photoRefused =
        image !== null && (error.status === 413 || error.errors.image != null);
      if (mounted.current) {
        setBanner(
          t(
            photoRefused
              ? 'ticketImageRejected'
              : kind === 'network'
              ? 'networkError'
              : kind === 'validation'
              ? 'ticketFormIncomplete'
              : kind === 'rateLimited'
              ? 'tooManyAttempts'
              : 'ticketSubmitFailed',
          ),
        );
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
      <KeyboardAvoidingView
        style={styles.flex}
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      >
        <ScrollView
          keyboardShouldPersistTaps="handled"
          contentContainerStyle={styles.content}
        >
          <View style={styles.top}>
            <Button
              variant="ghost"
              size="md"
              icon="arrow-left"
              title={t('back')}
              onPress={goBack}
              disabled={submitting}
              style={styles.back}
            />
            <AppText variant="label" color={colors.textMuted}>
              {t('ticketStepOf', { current: step, total: TOTAL_STEPS })}
            </AppText>
          </View>
          <StitchProgress
            step={step}
            total={TOTAL_STEPS}
            color={colors.accent}
          />
          <AppText variant="title" accessibilityRole="header">
            {step === 1 ? t('ticketStepWhat') : t('ticketStepMore')}
          </AppText>
          {step === 1 ? (
            <ChooseTopic selected={topic} onSelect={handleSelectTopic} />
          ) : (
            <>
              <DetailsStep
                topic={topic}
                title={title}
                details={details}
                anonymous={anonymous}
                image={image}
                errors={errors}
                submitting={submitting}
                banner={banner ?? pickMessage}
                onTitle={setTitle}
                onDetails={setDetails}
                onAnonymous={setAnonymous}
                onChangeTopic={goBack}
                onPick={pick}
                onClearImage={clear}
              />
              <Button
                variant="danger"
                icon="send"
                title={t('ticketSend')}
                onPress={handleSubmit}
                loading={submitting}
              />
            </>
          )}
        </ScrollView>
      </KeyboardAvoidingView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  flex: { flex: 1 },
  content: { padding: spacing.lg, gap: spacing.lg, paddingBottom: spacing.xxl },
  top: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  back: { alignSelf: 'flex-start', paddingHorizontal: spacing.sm },
});
