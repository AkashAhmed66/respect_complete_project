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
import type { Notice } from '../types/models';

const Notices = () => {
  const { t } = useTranslation();
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const feed = useFeed<Notice>({
    fetchPage: contentApi.fetchNotices,
    pushScreens: ['ViewNoticeScreen'],
    cacheKey: contentApi.PAGE_KEYS.notices,
  });
  const { markSeen } = feed;

  const open = useCallback(
    (item: Notice) => {
      markSeen(item.id);
      navigation.navigate('ViewNoticeScreen', item);
    },
    [markSeen, navigation],
  );

  return (
    <ContentList
      feed={feed}
      accent={feature.notice}
      icon="bullhorn"
      emptyMessage={t('noticesEmpty')}
      emptyHint={t('noticesEmptyHint')}
      renderItem={item => (
        <ContentFeedCard
          item={item}
          onOpen={open}
          accent={feature.notice}
          fallbackIcon="bullhorn"
          fallbackImage={DEFAULT_IMAGES.notice}
        />
      )}
    />
  );
};

export default Notices;
