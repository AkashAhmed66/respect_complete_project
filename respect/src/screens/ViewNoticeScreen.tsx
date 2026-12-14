import React from 'react';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { ContentDetail } from '../components/content/ContentDetail';
import { useMarkSeenOnOpen } from '../components/content/useMarkSeenOnOpen';
import type { SharedContentParamList } from '../navigation/types';

type Props = NativeStackScreenProps<SharedContentParamList, 'ViewNoticeScreen'>;

const ViewNoticeScreen = ({ route }: Props) => {
  const notice = route.params;
  useMarkSeenOnOpen('notices', notice.id);

  return (
    <ContentDetail
      title={notice.title}
      description={notice.description}
      author={notice.author}
      imageUri={notice.imageUrl}
    />
  );
};

export default ViewNoticeScreen;
