import React, { useCallback, useRef, useState } from 'react';
import {
  FlatList,
  StyleSheet,
  View,
  useWindowDimensions,
  type ViewToken,
} from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';
import { OnboardingSlideView } from '../components/onboarding/OnboardingSlideView';
import {
  ONBOARDING_SLIDES,
  type OnboardingSlide,
} from '../components/onboarding/slides';
import {
  Button,
  LanguageChip,
  ScreenBackground,
  StitchProgress,
} from '../components/ui';
import { spacing } from '../theme';
import type { OnboardingStackParamList } from '../navigation/types';

const VIEW_CONFIG = { itemVisiblePercentThreshold: 60 };
const SKIP_HEIGHT = 48;

/** Three pictorial slides, shown once after the first sign-in. */
export default function Onboarding({ onDone }: { onDone: () => void }) {
  const { t } = useTranslation();
  const insets = useSafeAreaInsets();
  const { width } = useWindowDimensions();
  const navigation =
    useNavigation<
      NativeStackNavigationProp<OnboardingStackParamList, 'onboarding'>
    >();
  const listRef = useRef<FlatList<OnboardingSlide>>(null);
  const [index, setIndex] = useState(0);
  const isLast = index === ONBOARDING_SLIDES.length - 1;

  // FlatList requires a stable callback for viewability changes.
  const onViewable = useRef(
    ({ viewableItems }: { viewableItems: ViewToken[] }) => {
      const first = viewableItems[0]?.index;
      if (first != null) {
        setIndex(first);
      }
    },
  ).current;

  const next = useCallback(() => {
    if (isLast) {
      onDone();
    } else {
      listRef.current?.scrollToIndex({ index: index + 1, animated: true });
    }
  }, [index, isLast, onDone]);

  return (
    <ScreenBackground>
      <View style={[styles.top, { paddingTop: insets.top + spacing.sm }]}>
        {isLast ? (
          <LanguageChip onPress={() => navigation.navigate('changeLanguage')} />
        ) : (
          <View />
        )}
        {isLast ? null : (
          <Button
            variant="ghost"
            size="md"
            title={t('skip')}
            onPress={onDone}
            style={styles.skip}
          />
        )}
      </View>
      <FlatList
        ref={listRef}
        data={ONBOARDING_SLIDES}
        horizontal
        pagingEnabled
        showsHorizontalScrollIndicator={false}
        keyExtractor={slide => slide.key}
        getItemLayout={(_, i) => ({
          length: width,
          offset: width * i,
          index: i,
        })}
        onViewableItemsChanged={onViewable}
        viewabilityConfig={VIEW_CONFIG}
        renderItem={({ item }) => (
          <OnboardingSlideView
            slide={item}
            title={t(item.titleKey)}
            body={t(item.bodyKey)}
            width={width}
          />
        )}
      />
      <View
        style={[styles.bottom, { paddingBottom: insets.bottom + spacing.lg }]}
      >
        <StitchProgress step={index + 1} total={ONBOARDING_SLIDES.length} />
        <Button
          title={isLast ? t('getStarted') : t('next')}
          onPress={next}
          style={styles.next}
        />
      </View>
    </ScreenBackground>
  );
}

const styles = StyleSheet.create({
  top: {
    minHeight: SKIP_HEIGHT,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: spacing.lg,
  },
  skip: { paddingHorizontal: spacing.lg },
  bottom: { paddingHorizontal: spacing.xl },
  next: { marginTop: spacing.xl },
});
