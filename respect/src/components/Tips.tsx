import React, { useCallback } from 'react';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { contentApi } from '../api';
import { FeedList } from './ui';
import { ContentFeedCard } from './content/ContentFeedCard';
import { ListBanner } from './content/ListBanner';
import { useFeed } from '../hooks/useFeed';
import type { SharedContentParamList } from '../navigation/types';
import type { Tip } from '../types/models';

const banner = require('../assets/images/brand-awareness.jpg');

const Tips = () => {
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const feed = useFeed<Tip>({ fetchPage: contentApi.fetchTips });
  const { markSeen } = feed;

  const open = useCallback(
    (item: Tip) => {
      markSeen(item.id);
      navigation.navigate('ViewTipScreen', item);
    },
    [markSeen, navigation],
  );

  return (
    <FeedList
      feed={feed}
      header={<ListBanner source={banner} />}
      renderItem={item => <ContentFeedCard item={item} onOpen={open} />}
    />
  );
};

export default Tips;
