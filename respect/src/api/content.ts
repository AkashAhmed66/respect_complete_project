import { http } from './client';
import { pageKey, save, shared } from '../cache/contentCache';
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

/**
 * `perPage` asks for a short page (Home only needs the newest few).
 *
 * A first page (no cursor) is saved as the latest copy of that list, whoever asked for it (a screen, Home, or a
 * push), and asking for it twice at once costs one request.
 */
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
  const request = async () => {
    const { data } = await http.get<PageDto<D>>(
      path,
      Object.keys(params).length > 0 ? { params } : undefined,
    );
    return mapPage(data, map);
  };
  if (cursor) {
    return request();
  }
  const key = pageKey(path, perPage);
  return shared(
    key,
    async () => {
      const page = await request();
      save(key, page);
      return page;
    },
    FIRST_PAGE_REUSE_MS,
  );
}

/** A first page fetched this recently is reused (screens that open one after another ask once). */
export const FIRST_PAGE_REUSE_MS = 3000;

/** Where each list's first page is saved: screens read these to open at once. */
export const PAGE_KEYS = {
  notices: pageKey('/notices'),
  tips: pageKey('/tips'),
  trainings: pageKey('/trainings'),
  surveys: pageKey('/surveys'),
  happiness: pageKey('/happiness-surveys'),
} as const;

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
