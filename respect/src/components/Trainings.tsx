import React, { useCallback } from 'react';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { contentApi } from '../api';
import { ContentFeedCard } from './content/ContentFeedCard';
import { DEFAULT_IMAGES } from './content/defaultImages';
import { ContentList } from './content/ContentList';
import { useFeed } from '../hooks/useFeed';
import { feature } from '../theme';
import type { SharedContentParamList } from '../navigation/types';
import type { Training } from '../types/models';

const Trainings = () => {
  const { t } = useTranslation();
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const feed = useFeed<Training>({
    fetchPage: contentApi.fetchTrainings,
    pushScreens: ['ViewTrainingScreen'],
    cacheKey: contentApi.PAGE_KEYS.trainings,
  });
  const { markSeen } = feed;

  const open = useCallback(
    (item: Training) => {
      markSeen(item.id);
      navigation.navigate('ViewTrainingScreen', item);
    },
    [markSeen, navigation],
  );

  return (
    <ContentList
      feed={feed}
      accent={feature.training}
      icon="school"
      emptyMessage={t('trainingsEmpty')}
      emptyHint={t('trainingsEmptyHint')}
      renderItem={item => (
        <ContentFeedCard
          item={item}
          onOpen={open}
          accent={feature.training}
          fallbackIcon="school"
          fallbackImage={DEFAULT_IMAGES.training}
        />
      )}
    />
  );
};

export default Trainings;
