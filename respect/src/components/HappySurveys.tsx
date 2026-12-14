import React, { useCallback } from 'react';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { contentApi } from '../api';
import { useFeed } from '../hooks/useFeed';
import { FeedCard, FeedList, ScreenBackground } from './ui';
import { ListHeader } from './survey/ListHeader';
import { formatApiDate } from '../utils/date';
import type { SharedContentParamList } from '../navigation/types';
import type { Happiness } from '../types/models';

const header = (
  <ListHeader source={require('../assets/images/satisfaction5555.jpg')} />
);

/** The satisfaction ("happiness") surveys list. The server hides ended surveys. */
export default function HappySurveys() {
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const feed = useFeed<Happiness>({ fetchPage: contentApi.fetchHappiness });

  const renderItem = useCallback(
    (item: Happiness) => (
      <FeedCard
        imageUri={item.imageUrl ?? undefined}
        title={item.title}
        date={formatApiDate(item.publishedAt)}
        unread={!item.seen}
        onPress={() => navigation.navigate('viewHappySurvey', item)}
      />
    ),
    [navigation],
  );

  return (
    <ScreenBackground>
      <FeedList feed={feed} renderItem={renderItem} header={header} />
    </ScreenBackground>
  );
}
