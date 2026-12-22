import React from 'react';
import { useTranslation } from 'react-i18next';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { ContentDetail } from '../components/content/ContentDetail';
import { DEFAULT_IMAGES } from '../components/content/defaultImages';
import { useMarkSeenOnOpen } from '../components/content/useMarkSeenOnOpen';
import { tipCategoryKey } from '../components/content/contentHelpers';
import { formatApiDate } from '../utils/date';
import type { SharedContentParamList } from '../navigation/types';

type Props = NativeStackScreenProps<SharedContentParamList, 'ViewTipScreen'>;

const ViewTipScreen = ({ route }: Props) => {
  const { t } = useTranslation();
  const tip = route.params;
  useMarkSeenOnOpen('tips', tip.id, tip.seen);

  const categoryKey = tipCategoryKey(tip.category);

  return (
    <ContentDetail
      title={tip.title}
      description={tip.description}
      descriptionHtml={tip.descriptionHtml}
      fromSuperAdmin={tip.fromSuperAdmin}
      author={tip.author}
      imageUri={tip.imageUrl}
      fallbackImage={DEFAULT_IMAGES.tip}
      date={formatApiDate(tip.publishedAt)}
      link={tip.link}
      category={categoryKey ? t(categoryKey) : undefined}
    />
  );
};

export default ViewTipScreen;
