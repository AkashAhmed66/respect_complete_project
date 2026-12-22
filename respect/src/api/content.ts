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

/** `perPage` asks for a short page (Home only needs the newest few). */
async function fetchList<D, T>(
  path: string,
  cursor: Cursor,
  map: (dto: D) => T,
  perPage?: number,
): Promise<Page<T>> {
  const params: Record<string, string | number> = {};
  if (cursor) {
    params.cursor = cursor;
  }
  if (perPage) {
    params.per_page = perPage;
  }
  const { data } = await http.get<PageDto<D>>(
    path,
    Object.keys(params).length > 0 ? { params } : undefined,
  );
  return mapPage(data, map);
}

// The server filters (publish date, factory, department), sorts newest first and flags `seen`.
export const fetchNotices = (cursor?: Cursor, perPage?: number) =>
  fetchList<NoticeDto, Notice>('/notices', cursor, mapNotice, perPage);
export const fetchTips = (cursor?: Cursor, perPage?: number) =>
  fetchList<TipDto, Tip>('/tips', cursor, mapTip, perPage);
export const fetchTrainings = (cursor?: Cursor, perPage?: number) =>
  fetchList<TrainingDto, Training>('/trainings', cursor, mapTraining, perPage);
export const fetchSurveys = (cursor?: Cursor, perPage?: number) =>
  fetchList<SurveySummaryDto, Survey>('/surveys', cursor, mapSurvey, perPage);
export const fetchHappiness = (cursor?: Cursor, perPage?: number) =>
  fetchList<HappinessSummaryDto, Happiness>(
    '/happiness-surveys',
    cursor,
    mapHappiness,
    perPage,
  );
