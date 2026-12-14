import React, { useCallback } from 'react';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { contentApi } from '../api';
import { FeedList } from './ui';
import { ContentFeedCard } from './content/ContentFeedCard';
import { ListBanner } from './content/ListBanner';
import { useFeed } from '../hooks/useFeed';
import type { SharedContentParamList } from '../navigation/types';
import type { Notice } from '../types/models';

const banner = require('../assets/images/order.jpg');

const Notices = () => {
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const feed = useFeed<Notice>({ fetchPage: contentApi.fetchNotices });
  const { markSeen } = feed;

  const open = useCallback(
    (item: Notice) => {
      markSeen(item.id);
      navigation.navigate('ViewNoticeScreen', item);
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

export default Notices;
