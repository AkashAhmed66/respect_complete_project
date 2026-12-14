import React, { useCallback } from 'react';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { contentApi } from '../api';
import { FeedList } from './ui';
import { ContentFeedCard } from './content/ContentFeedCard';
import { ListBanner } from './content/ListBanner';
import { useFeed } from '../hooks/useFeed';
import type { SharedContentParamList } from '../navigation/types';
import type { Training } from '../types/models';

const banner = require('../assets/images/analysis.jpg');

const Trainings = () => {
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const feed = useFeed<Training>({ fetchPage: contentApi.fetchTrainings });
  const { markSeen } = feed;

  const open = useCallback(
    (item: Training) => {
      markSeen(item.id);
      navigation.navigate('ViewTrainingScreen', item);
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

export default Trainings;
