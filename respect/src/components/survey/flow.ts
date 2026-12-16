import type { Question } from '../../types/models';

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
