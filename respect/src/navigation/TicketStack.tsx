import React from 'react';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { useTranslation } from 'react-i18next';
import Tickets from '../screens/Tickets';
import CreateTicket from '../components/CreateTicket';
import ViewTicketScreen from '../screens/ViewTicketScreen';
import TicketSubmitSuccess from '../screens/TicketSubmitSuccess';
import PlusButton from '../components/PlusButton';
import { stackScreenOptions } from './screenOptions';
import type { TicketStackParamList } from './types';

const Stack = createNativeStackNavigator<TicketStackParamList>();

const renderPlusButton = () => <PlusButton />;

export default function TicketStack() {
  const { t } = useTranslation();
  return (
    <Stack.Navigator
      screenOptions={{ ...stackScreenOptions(), headerTitle: t('Grievances') }}
    >
      <Stack.Screen
        name="ticket"
        component={Tickets}
        options={{ headerRight: renderPlusButton }}
      />
      <Stack.Screen name="createTicket" component={CreateTicket} />
      <Stack.Screen name="ViewTicketScreen" component={ViewTicketScreen} />
      <Stack.Screen
        name="ticketSubmitSuccess"
        component={TicketSubmitSuccess}
      />
    </Stack.Navigator>
  );
}
