import { http } from './client';
import { load, save } from '../cache/contentCache';
import { toApiError } from './errors';
import { idempotencyHeaders } from './idempotency';
import {
  mapAttemptResult,
  mapHappinessDetail,
  mapSurveyDetail,
  toAnswerDtos,
  unwrapResource,
} from './mappers';
import type {
  AttemptResultDto,
  HappinessDetailDto,
  SurveyDetailDto,
} from './dto';
import type {
  AnswerInput,
  AttemptResult,
  HappinessDetail,
  ID,
  SurveyDetail,
} from '../types/models';

/** A quiz with its questions (the correct answers are never sent to the client). */
export async function fetchSurvey(id: ID): Promise<SurveyDetail> {
  return readThrough(`detail:/surveys/${id}`, async () => {
    const { data } = await http.get<
      SurveyDetailDto | { data: SurveyDetailDto }
    >(`/surveys/${id}`);
    return mapSurveyDetail(unwrapResource(data));
  });
}

/**
 * Ask the server; keep the answer; if the phone cannot reach the server, open the last copy instead. Only a
 * connection problem falls back: a real answer such as "no longer available" is shown as it is.
 */
async function readThrough<T>(
  key: string,
  fetch: () => Promise<T>,
): Promise<T> {
  try {
    const fresh = await fetch();
    save(key, fresh);
    return fresh;
  } catch (error) {
    if (toApiError(error).kind === 'network') {
      const saved = await load<T>(key);
      if (saved) {
        return saved.value;
      }
    }
    throw error;
  }
}

/**
 * Submit a quiz attempt; scoring is server side. Errors: `409 already_submitted`,
 * `409 survey_ended`, `422` (incomplete answers).
 */
export async function submitAttempt(
  surveyId: ID,
  answers: AnswerInput[],
  idempotencyKey?: string,
): Promise<AttemptResult> {
  const { data } = await http.post<
    AttemptResultDto | { data: AttemptResultDto }
  >(
    `/surveys/${surveyId}/attempts`,
    { answers: toAnswerDtos(answers) },
    idempotencyHeaders(idempotencyKey),
  );
  return mapAttemptResult(unwrapResource(data));
}

export async function fetchHappinessSurvey(id: ID): Promise<HappinessDetail> {
  return readThrough(`detail:/happiness-surveys/${id}`, async () => {
    const { data } = await http.get<
      HappinessDetailDto | { data: HappinessDetailDto }
    >(`/happiness-surveys/${id}`);
    return mapHappinessDetail(unwrapResource(data));
  });
}

/** Errors: `409 already_submitted`, `409 survey_ended`, `422`. */
export async function submitHappinessResponse(
  surveyId: ID,
  answers: AnswerInput[],
  idempotencyKey?: string,
): Promise<void> {
  await http.post(
    `/happiness-surveys/${surveyId}/responses`,
    { answers: toAnswerDtos(answers) },
    idempotencyHeaders(idempotencyKey),
  );
}
