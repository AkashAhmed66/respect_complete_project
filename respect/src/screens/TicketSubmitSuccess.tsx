import React from 'react';
import { ScrollView, StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type {
  NativeStackNavigationProp,
  NativeStackScreenProps,
} from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import {
  AppText,
  Button,
  ScreenBackground,
  StitchLine,
  SuccessMark,
} from '../components/ui';
import NextSteps from '../components/ticket/NextSteps';
import type { TicketStackParamList } from '../navigation/types';
import { colors, spacing } from '../theme';

type Props = NativeStackScreenProps<
  TicketStackParamList,
  'ticketSubmitSuccess'
>;

/** Step 3 of the report flow: it was sent, here is your number, here is what happens next. */
export default function TicketSubmitSuccess({ route }: Props) {
  const { t } = useTranslation();
  const navigation =
    useNavigation<NativeStackNavigationProp<TicketStackParamList>>();
  const number = route.params?.number;
  return (
    <ScreenBackground>
      <ScrollView contentContainerStyle={styles.content}>
        <View style={styles.hero}>
          <SuccessMark />
          <AppText variant="display" accessibilityRole="header">
            {t('ticketSent')}
          </AppText>
          {number ? (
            <View
              style={styles.number}
              accessible
              accessibilityLabel={`${t('ticketYourNumber')}: ${number}`}
            >
              <AppText variant="label" color={colors.textMuted}>
                {t('ticketYourNumber')}
              </AppText>
              <AppText variant="display" color={colors.accent}>
                {number}
              </AppText>
            </View>
          ) : null}
        </View>
        <StitchLine />
        <AppText variant="heading">{t('ticketWhatNext')}</AppText>
        <NextSteps />
        <Button
          title={t('ticketSeeMine')}
          onPress={() => navigation.navigate('ticket')}
        />
      </ScrollView>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  content: { padding: spacing.xl, gap: spacing.xl },
  hero: { alignItems: 'center', gap: spacing.lg },
  number: { alignItems: 'center' },
});
