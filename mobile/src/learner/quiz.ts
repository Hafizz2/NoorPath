import type { Lesson, Question } from '@/content/types';

/**
 * Quiz grading on the phone — the same rules as the server
 * (App\Models\Question::isCorrect, LearnerActions::submitQuiz), so the score
 * shown offline is the score the server records when it syncs.
 *
 * An answer is a position (choice, true_false, image_choice) or, for order and
 * match, the original positions in the order the learner put them (all
 * correct = 0, 1, 2 …).
 */
export type Answer = number | number[] | null;

export const answersWithList = (q: Question) => q.type === 'order' || q.type === 'match';

export function isCorrect(question: Question, answer: Answer): boolean {
  if (answersWithList(question)) {
    const count = (question.options ?? []).length;
    return Array.isArray(answer) && count > 0 && answer.length === count && answer.every((value, i) => Number(value) === i);
  }
  return typeof answer === 'number' && answer === Number(question.correct_index);
}

export type QuizResult = { scorePercent: number; passed: boolean; earnedPoints: number; totalPoints: number };

export function grade(lesson: Lesson, answers: Record<number, Answer>): QuizResult {
  const questions = lesson.quiz?.questions ?? [];
  const totalPoints = questions.reduce((sum, q) => sum + q.points, 0);
  const earnedPoints = questions.reduce((sum, q) => sum + (isCorrect(q, answers[q.id] ?? null) ? q.points : 0), 0);
  const scorePercent = totalPoints > 0 ? Math.round((earnedPoints / totalPoints) * 100) : 0;
  return { scorePercent, passed: scorePercent >= (lesson.quiz?.pass_percent ?? 60), earnedPoints, totalPoints };
}

/** Stars on the journey map, as on the web: 90%+ three, 75%+ two, otherwise one. */
export const starsFor = (scorePercent: number | null) => (scorePercent === null ? 1 : scorePercent >= 90 ? 3 : scorePercent >= 75 ? 2 : 1);

/** Shuffled positions 0..n-1, never already in the right order (when n > 1). */
export function shuffledPositions(n: number): number[] {
  const positions = Array.from({ length: n }, (_, i) => i);
  if (n < 2) return positions;
  do {
    for (let i = n - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [positions[i], positions[j]] = [positions[j], positions[i]];
    }
  } while (positions.every((v, i) => v === i));
  return positions;
}
