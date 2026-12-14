import { colors } from '../../theme';
import type { Question } from '../../types/models';

export interface FaceLook {
  icon: string;
  color: string;
}

/** Most satisfied first (option value 1) to least satisfied last (value 5). */
const FACES: readonly FaceLook[] = [
  { icon: 'emoticon-excited-outline', color: colors.success },
  { icon: 'emoticon-happy-outline', color: colors.success },
  { icon: 'emoticon-neutral-outline', color: colors.warning },
  { icon: 'emoticon-sad-outline', color: colors.danger },
  { icon: 'emoticon-angry-outline', color: colors.danger },
];

/** The face row only makes sense for exactly five options; anything else uses the list. */
export function hasFaceScale(optionCount: number): boolean {
  return optionCount === FACES.length;
}

/** The face for the option at `index` (in the order the server sent them). */
export function faceAt(index: number): FaceLook | undefined {
  return FACES[index];
}

export function canAdvance(
  question: Question | undefined,
  answers: Record<number, number>,
): boolean {
  return question !== undefined && answers[question.id] !== undefined;
}

export function isLastStep(index: number, total: number): boolean {
  return index >= total - 1;
}

/** Back from the first question stays on it; the bar hides Back there. */
export function previousStep(index: number): number {
  return Math.max(0, index - 1);
}

export function nextStep(index: number, total: number): number {
  return Math.min(total - 1, index + 1);
}

export interface Verdict {
  questionId: number;
  text: string;
  correct: boolean;
}

export function toVerdicts(
  questions: Question[],
  results: { questionId: number; correct: boolean }[],
): Verdict[] {
  const byId = new Map(results.map(item => [item.questionId, item.correct]));
  return questions.map(question => ({
    questionId: question.id,
    text: question.text,
    correct: byId.get(question.id) === true,
  }));
}

export function roundPercent(percent: number): number {
  return Math.round(percent);
}
