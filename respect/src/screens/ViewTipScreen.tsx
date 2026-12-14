import React from 'react';
import { useTranslation } from 'react-i18next';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';
import { ContentDetail } from '../components/content/ContentDetail';
import { useMarkSeenOnOpen } from '../components/content/useMarkSeenOnOpen';
import type { SharedContentParamList } from '../navigation/types';

type Props = NativeStackScreenProps<SharedContentParamList, 'ViewTipScreen'>;

/** Dashboard category ids; 5 ("Others") and unknown ids are shown as "Others" or hidden. */
const CATEGORY_KEYS: Record<number, string> = {
  1: 'categoryFinancialLiteracy',
  2: 'categoryHealthWellBeing',
  3: 'categoryWorkplaceSafety',
  4: 'categoryPeopleDevelopment',
  5: 'Others',
};

const ViewTipScreen = ({ route }: Props) => {
  const { t } = useTranslation();
  const tip = route.params;
  useMarkSeenOnOpen('tips', tip.id);

  const categoryKey = tip.category ? CATEGORY_KEYS[tip.category.id] : undefined;

  return (
    <ContentDetail
      title={tip.title}
      description={tip.description}
      author={tip.author}
      imageUri={tip.imageUrl}
      link={tip.link}
      category={categoryKey ? t(categoryKey) : undefined}
    />
  );
};

export default ViewTipScreen;
