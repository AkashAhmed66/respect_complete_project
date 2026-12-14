import React, { useCallback } from 'react';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { contentApi } from '../api';
import { useFeed } from '../hooks/useFeed';
import { FeedCard, FeedList, ScreenBackground } from './ui';
import { ListHeader } from './survey/ListHeader';
import { formatApiDate } from '../utils/date';
import type { SharedContentParamList } from '../navigation/types';
import type { Survey } from '../types/models';

const header = <ListHeader source={require('../assets/images/learning.jpg')} />;

/** The "Quiz & Learn" list. The server hides ended surveys and flags the answered ones. */
export default function Surveys() {
  const navigation =
    useNavigation<NativeStackNavigationProp<SharedContentParamList>>();
  const feed = useFeed<Survey>({ fetchPage: contentApi.fetchSurveys });

  const renderItem = useCallback(
    (item: Survey) => (
      <FeedCard
        imageUri={item.imageUrl ?? undefined}
        title={item.title}
        date={formatApiDate(item.publishedAt)}
        unread={!item.seen}
        onPress={() => navigation.navigate('viewSurvey', item)}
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
