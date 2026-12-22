import React, { useMemo } from 'react';
import { RefreshControl, ScrollView, StyleSheet, View } from 'react-native';
import { useNavigation } from '@react-navigation/native';
import type { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useTranslation } from 'react-i18next';
import Header from '../components/Header';
import Services from '../components/Services';
import { ForYouRow } from '../components/home/ForYouRow';
import { GrievanceCard } from '../components/home/GrievanceCard';
import { HomeSkeleton } from '../components/home/HomeSkeleton';
import { LatestNoticeCard } from '../components/home/LatestNoticeCard';
import { SummaryCard } from '../components/home/SummaryCard';
import { TodoCard } from '../components/home/TodoCard';
import { deriveHome } from '../components/home/homeLogic';
import type { ServiceNavigation } from '../components/home/serviceTiles';
import { ScreenBackground, SectionTitle } from '../components/ui';
import { useHomeData } from '../hooks/useHomeData';
import { colors, spacing } from '../theme';
import type { HomeStackParamList } from '../navigation/types';

const Homescreen = () => {
  const { t } = useTranslation();
  const insets = useSafeAreaInsets();
  const navigation =
    useNavigation<NativeStackNavigationProp<HomeStackParamList, 'home'>>();
  const tabs = useNavigation<ServiceNavigation['tabs']>();
  const { lists, status, refreshing, refresh } = useHomeData();
  const view = useMemo(() => deriveHome(lists), [lists]);
  const ready = status === 'ready';

  return (
    <ScreenBackground>
      <ScrollView
        contentContainerStyle={{
          paddingTop: insets.top,
          paddingBottom: spacing.xl,
        }}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={refresh}
            tintColor={colors.primary}
            colors={[colors.primary]}
          />
        }
      >
        <Header
          onChangeLanguage={() => navigation.navigate('changeLanguage')}
        />

        <View style={styles.first}>
          <SummaryCard />
        </View>

        {view.latestNotice ? (
          <>
            <SectionTitle
              title={t('homeLatestNotice')}
              actionLabel={t('homeSeeAll')}
              onAction={() => tabs.navigate('Notice', { screen: 'Notice' })}
            />
            <LatestNoticeCard notice={view.latestNotice} />
          </>
        ) : null}

        {!ready ? <HomeSkeleton /> : null}

        <Services />

        {view.todo.length > 0 ? (
          <View style={styles.block}>
            <TodoCard items={view.todo} />
          </View>
        ) : null}

        {ready ? (
          <View style={styles.block}>
            <GrievanceCard
              openCount={view.openTickets.length}
              latest={view.latestTicket}
            />
          </View>
        ) : null}

        {view.forYou.length > 0 ? (
          <>
            <SectionTitle title={t('homeForYou')} />
            <ForYouRow items={view.forYou} />
          </>
        ) : null}
      </ScrollView>
    </ScreenBackground>
  );
};

export default Homescreen;

const styles = StyleSheet.create({
  first: { marginTop: spacing.lg },
  block: { marginTop: spacing.lg },
});
