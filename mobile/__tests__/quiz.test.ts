import type { Lesson, Question } from '@/content/types';
import { grade, isCorrect, shuffledPositions, starsFor } from '@/learner/quiz';

const q = (over: Partial<Question>): Question => ({
  id: 1, type: 'choice', question: 'Q', options: ['A', 'B', 'C'], option_images: [], image_url: null, audio_url: null,
  note_text: null, note_citation: null, points: 5, correct_index: 1, explanation: null, ...over,
});

describe('quiz grading (same rules as App\Models\Question::isCorrect)', () => {
  it('checks a choice by position', () => {
    expect(isCorrect(q({}), 1)).toBe(true);
    expect(isCorrect(q({}), 0)).toBe(false);
    expect(isCorrect(q({}), null)).toBe(false);
  });

  it('checks order and match by the original positions in order', () => {
    const order = q({ type: 'order', options: ['first', 'second', 'third'] });
    expect(isCorrect(order, [0, 1, 2])).toBe(true);
    expect(isCorrect(order, [1, 0, 2])).toBe(false);
    expect(isCorrect(order, [0, 1])).toBe(false);
    const match = q({ type: 'match', options: [['a', '1'], ['b', '2']] });
    expect(isCorrect(match, [0, 1])).toBe(true);
    expect(isCorrect(match, 0)).toBe(false);
  });

  it('scores by points and passes at the pass percent', () => {
    const lesson = { quiz: { id: 1, pass_percent: 60, questions: [q({ id: 1, points: 5 }), q({ id: 2, points: 5, correct_index: 0 })] } } as unknown as Lesson;
    expect(grade(lesson, { 1: 1, 2: 0 })).toEqual({ scorePercent: 100, passed: true, earnedPoints: 10, totalPoints: 10 });
    expect(grade(lesson, { 1: 1, 2: 2 })).toMatchObject({ scorePercent: 50, passed: false, earnedPoints: 5 });
  });

  it('gives stars like the web app', () => {
    expect([starsFor(95), starsFor(80), starsFor(60), starsFor(null)]).toEqual([3, 2, 1, 1]);
  });

  it('never shuffles into the right order', () => {
    for (let i = 0; i < 50; i++) expect(shuffledPositions(3)).not.toEqual([0, 1, 2]);
    expect(shuffledPositions(1)).toEqual([0]);
  });
});
