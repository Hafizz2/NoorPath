<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * "Paste questions": turns plain text, written in Word or Telegram, into quiz
 * questions. Multiple choice uses the long-standing Aiken format (as in
 * Moodle); a few small additions cover the other question types. Questions
 * are separated by an empty line; keywords work in English or Amharic.
 *
 *     How many times do you wash your face in wudu?
 *     A) Once
 *     B) Three times
 *     ANSWER: B
 *     WHY: The Prophet ﷺ washed three times.
 *
 *     Sleeping lying down breaks wudu.
 *     ANSWER: TRUE
 *
 *     ORDER: Put the steps of wudu in order
 *     - Intention
 *     - Wash your hands
 *
 *     MATCH: Match each word to its meaning
 *     Salah = Prayer
 *     Sawm = Fasting
 */
class QuestionParser
{
    private const ANSWER = '(?:ANSWER|መልስ)';

    private const WHY = '(?:WHY|EXPLANATION|ማብራሪያ)';

    private const TRUE_WORDS = ['true', 't', 'yes', 'እውነት', 'ትክክል', 'አዎ'];

    private const FALSE_WORDS = ['false', 'f', 'no', 'ሐሰት', 'ሀሰት', 'ውሸት', 'አይደለም'];

    /**
     * @return array{questions: list<array{type: string, question: string, options: list<mixed>, correct_index: int, explanation: ?string}>, errors: list<string>}
     */
    public static function parse(string $text): array
    {
        $questions = [];
        $errors = [];

        $blocks = preg_split('/\R\s*\R/u', trim(str_replace("\u{FEFF}", '', $text))) ?: [];

        foreach (array_values(array_filter($blocks, fn ($b) => trim($b) !== '')) as $n => $block) {
            $result = self::parseBlock($block);

            if (is_string($result)) {
                $errors[] = 'Question '.($n + 1).' ('.Str::limit(strtok(trim($block), "\n"), 40).'): '.$result;
            } else {
                $questions[] = $result;
            }
        }

        return ['questions' => $questions, 'errors' => $errors];
    }

    /** @return array<string, mixed>|string the question, or what's wrong with it */
    private static function parseBlock(string $block): array|string
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $block)), fn ($l) => $l !== ''));

        $explanation = null;
        $answer = null;
        $rest = [];
        foreach ($lines as $line) {
            if (preg_match('/^'.self::WHY.'\s*[:：]\s*(.+)$/iu', $line, $m)) {
                $explanation = $m[1];
            } elseif (preg_match('/^'.self::ANSWER.'\s*[:：]\s*(.+)$/iu', $line, $m)) {
                $answer = trim($m[1]);
            } else {
                $rest[] = $line;
            }
        }

        $first = preg_replace('/^\d+\s*[.)]\s*/u', '', array_shift($rest) ?? '');

        if (preg_match('/^(ORDER|ቅደም ተከተል)\s*[:：]\s*(.+)$/iu', $first, $m)) {
            $items = array_map(fn ($l) => preg_replace('/^(?:[-•*]|\d+\s*[.)])\s*/u', '', $l), $rest);

            return count($items) < 2 ? 'list at least 2 items to put in order.' : self::question('order', $m[2], $items, 0, $explanation);
        }

        if (preg_match('/^(MATCH|አዛምድ)\s*[:：]\s*(.+)$/iu', $first, $m)) {
            $pairs = [];
            foreach ($rest as $line) {
                if (! preg_match('/^(.+?)\s*(?:=|→|->|—|–)\s*(.+)$/u', $line, $p)) {
                    return 'write each pair as "word = meaning".';
                }
                $pairs[] = [trim($p[1]), trim($p[2])];
            }

            return count($pairs) < 2 ? 'list at least 2 pairs to match.' : self::question('match', $m[2], $pairs, 0, $explanation);
        }

        if ($first === '') {
            return 'the question is empty.';
        }

        if ($answer === null) {
            return 'add an "ANSWER:" line.';
        }

        $options = [];
        foreach ($rest as $line) {
            if (! preg_match('/^([A-Ha-h])\s*[.)]\s*(.+)$/u', $line, $m)) {
                return 'answers should start with A), B), C)…';
            }
            $options[] = $m[2];
        }

        $word = mb_strtolower(rtrim($answer, '.'));
        if ($options === [] && (in_array($word, self::TRUE_WORDS, true) || in_array($word, self::FALSE_WORDS, true))) {
            return self::question('true_false', $first, [], in_array($word, self::TRUE_WORDS, true) ? 0 : 1, $explanation);
        }

        if (count($options) < 2) {
            return 'give at least 2 answers (A, B…), or answer TRUE or FALSE.';
        }

        $index = ord(strtoupper($answer[0])) - ord('A');
        if (strlen($answer) > 1 && ! preg_match('/^[A-Ha-h]\W*$/', $answer) || $index < 0 || $index >= count($options)) {
            return 'ANSWER must be a letter from A to '.chr(ord('A') + count($options) - 1).'.';
        }

        return self::question('choice', $first, $options, $index, $explanation);
    }

    private static function question(string $type, string $question, array $options, int $correct, ?string $explanation): array
    {
        return ['type' => $type, 'question' => $question, 'options' => $options, 'correct_index' => $correct, 'explanation' => $explanation];
    }
}
