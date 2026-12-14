import type { ImageSourcePropType } from 'react-native';

export interface TicketTopic {
  /** Sent to the API as `topic`; also the i18n key of its label. Do not rename: the dashboard filters on it. */
  key: string;
  image: ImageSourcePropType;
}

export const TICKET_TOPICS: readonly TicketTopic[] = [
  { key: 'ChildLabor', image: require('../../assets/images/childlabour.jpg') },
  { key: 'ForcedLabor', image: require('../../assets/images/forcedlabor.jpg') },
  {
    key: 'HarassmentAbuse',
    image: require('../../assets/images/harassment.jpg'),
  },
  {
    key: 'Discrimination',
    image: require('../../assets/images/discrimination.jpg'),
  },
  {
    key: 'WorkingHours',
    image: require('../../assets/images/workinghours.jpg'),
  },
  {
    key: 'WagesBenefits',
    image: require('../../assets/images/wagesbenefit.jpg'),
  },
  {
    key: 'HealthSafety',
    image: require('../../assets/images/healthsafety.jpg'),
  },
  { key: 'Food', image: require('../../assets/images/food.jpg') },
  { key: 'Dormitory', image: require('../../assets/images/dorm.jpg') },
  { key: 'Environment', image: require('../../assets/images/env.jpg') },
  { key: 'Others', image: require('../../assets/images/others.jpg') },
];
