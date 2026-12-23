import React from 'react';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { ContentDetail } from '../components/content/ContentDetail';
import { DEFAULT_IMAGES } from '../components/content/defaultImages';
import { useMarkSeenOnOpen } from '../components/content/useMarkSeenOnOpen';
import { formatApiDate } from '../utils/date';
import type { SharedContentParamList } from '../navigation/types';

type Props = NativeStackScreenProps<
  SharedContentParamList,
  'ViewTrainingScreen'
>;

const ViewTrainingScreen = ({ route }: Props) => {
  const training = route.params;
  useMarkSeenOnOpen('trainings', training.id, training.seen);

  return (
    <ContentDetail
      title={training.title}
      description={training.description}
      descriptionHtml={training.descriptionHtml}
      fromSuperAdmin={training.fromSuperAdmin}
      author={training.author}
      imageUri={training.imageUrl}
      fallbackImage={DEFAULT_IMAGES.training}
      date={formatApiDate(training.publishedAt)}
      link={training.link}
    />
  );
};

export default ViewTrainingScreen;
