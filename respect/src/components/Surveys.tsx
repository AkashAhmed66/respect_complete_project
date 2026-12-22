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
import type { Survey } from '../types/models';

/** The "Quiz & Learn" list. The server hides ended surveys and flags the answered ones. */
export default function Surveys() {
  const { t } = useTranslation();
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const feed = useFeed<Survey>({
    fetchPage: contentApi.fetchSurveys,
    pushScreens: ['survey'],
    cacheKey: contentApi.PAGE_KEYS.surveys,
  });

  return (
    <SurveyList
      feed={feed}
      accent={feature.quiz}
      fallbackIcon="head-lightbulb"
      fallbackImage={DEFAULT_IMAGES.quiz}
      emptyIcon="head-lightbulb"
      emptyMessage={t('svNoQuizzes')}
      emptyHint={t('svNoQuizzesHint')}
      onOpen={item => navigation.navigate('viewSurvey', item)}
    />
  );
}
