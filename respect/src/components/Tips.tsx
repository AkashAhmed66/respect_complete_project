import React, { useCallback } from 'react';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import { contentApi } from '../api';
import { ContentFeedCard } from './content/ContentFeedCard';
import { DEFAULT_IMAGES } from './content/defaultImages';
import { ContentList } from './content/ContentList';
import { tipCategoryKey } from './content/contentHelpers';
import { useFeed } from '../hooks/useFeed';
import { feature } from '../theme';
import type { SharedContentParamList } from '../navigation/types';
import type { Tip } from '../types/models';

const Tips = () => {
  const { t } = useTranslation();
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const feed = useFeed<Tip>({
    fetchPage: contentApi.fetchTips,
    pushScreens: ['ViewTipScreen'],
    cacheKey: contentApi.PAGE_KEYS.tips,
  });
  const { markSeen } = feed;

  const open = useCallback(
    (item: Tip) => {
      markSeen(item.id);
      navigation.navigate('ViewTipScreen', item);
    },
    [markSeen, navigation],
  );

  const categoryText = (item: Tip) => {
    const key = tipCategoryKey(item.category);
    return key ? t(key) : undefined;
  };

  return (
    <ContentList
      feed={feed}
      accent={feature.tips}
      icon="lightbulb-on"
      emptyMessage={t('tipsEmpty')}
      emptyHint={t('tipsEmptyHint')}
      renderItem={item => (
        <ContentFeedCard
          item={item}
          onOpen={open}
          accent={feature.tips}
          fallbackIcon="lightbulb-on"
          fallbackImage={DEFAULT_IMAGES.tip}
          category={categoryText(item)}
        />
      )}
    />
  );
};

export default Tips;
