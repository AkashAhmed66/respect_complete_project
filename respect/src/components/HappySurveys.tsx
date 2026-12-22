import React from 'react';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { contentApi } from '../api';
import { useFeed } from '../hooks/useFeed';
import { SurveyList } from './survey/SurveyList';
import { DEFAULT_IMAGES } from './content/defaultImages';
import { feature } from '../theme';
import type { SharedContentParamList } from '../navigation/types';
import type { Happiness } from '../types/models';

/** The satisfaction ("happiness") surveys list. The server hides ended surveys. */
export default function HappySurveys() {
  const { t } = useTranslation();
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const feed = useFeed<Happiness>({
    fetchPage: contentApi.fetchHappiness,
    pushScreens: ['happySurvey'],
    cacheKey: contentApi.PAGE_KEYS.happiness,
  });

  return (
    <SurveyList
      feed={feed}
      accent={feature.survey}
      fallbackIcon="emoticon-happy-outline"
      fallbackImage={DEFAULT_IMAGES.happiness}
      emptyIcon="emoticon-happy-outline"
      emptyMessage={t('svNoSurveys')}
      emptyHint={t('svNoSurveysHint')}
      onOpen={item => navigation.navigate('viewHappySurvey', item)}
    />
  );
}
