import React from 'react';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { ContentDetail } from '../components/content/ContentDetail';
import { DEFAULT_IMAGES } from '../components/content/defaultImages';
import { useMarkSeenOnOpen } from '../components/content/useMarkSeenOnOpen';
import { formatApiDate } from '../utils/date';
import type { SharedContentParamList } from '../navigation/types';

type Props = NativeStackScreenProps<SharedContentParamList, 'ViewNoticeScreen'>;

const ViewNoticeScreen = ({ route }: Props) => {
  const notice = route.params;
  useMarkSeenOnOpen('notices', notice.id, notice.seen);

  return (
    <ContentDetail
      title={notice.title}
      description={notice.description}
      descriptionHtml={notice.descriptionHtml}
      fromSuperAdmin={notice.fromSuperAdmin}
      author={notice.author}
      imageUri={notice.imageUrl}
      fallbackImage={DEFAULT_IMAGES.notice}
      date={formatApiDate(notice.publishedAt)}
    />
  );
};

export default ViewNoticeScreen;
