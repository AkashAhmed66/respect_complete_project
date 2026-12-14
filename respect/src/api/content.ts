import { http } from './client';
import {
  mapHappiness,
  mapNotice,
  mapPage,
  mapSurvey,
  mapTip,
  mapTraining,
} from './mappers';
import type {
  HappinessSummaryDto,
  NoticeDto,
  PageDto,
  SurveySummaryDto,
  TipDto,
  TrainingDto,
} from './dto';
import type {
  Happiness,
  Notice,
  Page,
  Survey,
  Tip,
  Training,
} from '../types/models';

/** `null`/`undefined` requests the first page. */
export type Cursor = string | null | undefined;

async function fetchList<D, T>(
  path: string,
  cursor: Cursor,
  map: (dto: D) => T,
): Promise<Page<T>> {
  const { data } = await http.get<PageDto<D>>(
    path,
    cursor ? { params: { cursor } } : undefined,
  );
  return mapPage(data, map);
}

// The server filters (publish date, factory, department), sorts newest first and flags `seen`.
export const fetchNotices = (cursor?: Cursor) =>
  fetchList<NoticeDto, Notice>('/notices', cursor, mapNotice);
export const fetchTips = (cursor?: Cursor) =>
  fetchList<TipDto, Tip>('/tips', cursor, mapTip);
export const fetchTrainings = (cursor?: Cursor) =>
  fetchList<TrainingDto, Training>('/trainings', cursor, mapTraining);
export const fetchSurveys = (cursor?: Cursor) =>
  fetchList<SurveySummaryDto, Survey>('/surveys', cursor, mapSurvey);
export const fetchHappiness = (cursor?: Cursor) =>
  fetchList<HappinessSummaryDto, Happiness>(
    '/happiness-surveys',
    cursor,
    mapHappiness,
  );
