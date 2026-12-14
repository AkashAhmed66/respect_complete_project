import { http } from './client';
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
  const { data } = await http.get<SurveyDetailDto | { data: SurveyDetailDto }>(
    `/surveys/${id}`,
  );
  return mapSurveyDetail(unwrapResource(data));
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
  const { data } = await http.get<
    HappinessDetailDto | { data: HappinessDetailDto }
  >(`/happiness-surveys/${id}`);
  return mapHappinessDetail(unwrapResource(data));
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
