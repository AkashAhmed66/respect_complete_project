import {
  canAdvance,
  faceAt,
  hasFaceScale,
  isLastStep,
  nextStep,
  previousStep,
  roundPercent,
  toVerdicts,
} from '../src/components/survey/flow';
import type { Question } from '../src/types/models';

const question = (id: number): Question => ({
  id,
  text: `Q${id}`,
  options: [{ value: 1, label: 'A' }],
});

describe('step navigation', () => {
  it('knows the last step and never leaves the range', () => {
    expect(isLastStep(2, 3)).toBe(true);
    expect(isLastStep(1, 3)).toBe(false);
    expect(nextStep(2, 3)).toBe(2);
    expect(nextStep(0, 3)).toBe(1);
    expect(previousStep(0)).toBe(0);
    expect(previousStep(2)).toBe(1);
  });
});

describe('canAdvance', () => {
  it('needs an answer to the current question', () => {
    expect(canAdvance(question(1), {})).toBe(false);
    expect(canAdvance(question(1), { 2: 1 })).toBe(false);
    expect(canAdvance(question(1), { 1: 1 })).toBe(true);
    expect(canAdvance(undefined, { 1: 1 })).toBe(false);
  });
});

describe('face scale', () => {
  it('is used for exactly five options, happiest first', () => {
    expect(hasFaceScale(5)).toBe(true);
    expect(hasFaceScale(4)).toBe(false);
    expect(faceAt(0)?.icon).toBe('emoticon-excited-outline');
    expect(faceAt(4)?.icon).toBe('emoticon-angry-outline');
    expect(faceAt(5)).toBeUndefined();
  });
});

describe('toVerdicts', () => {
  it('marks each question from the results, missing ones as wrong', () => {
    const verdicts = toVerdicts(
      [question(1), question(2)],
      [{ questionId: 1, correct: true }],
    );
    expect(verdicts).toEqual([
      { questionId: 1, text: 'Q1', correct: true },
      { questionId: 2, text: 'Q2', correct: false },
    ]);
    expect(roundPercent(66.67)).toBe(67);
  });
});
