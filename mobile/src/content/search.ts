import type { SearchDoc, SearchIndex } from './types';

/**
 * Searching the lessons, guides and daily tasks on the phone, from the same
 * index the web app downloads (App\Support\SearchIndex). A word also finds its
 * synonyms (ሶላት ↔ ሰላት ↔ prayer); the title counts more than the text; a
 * result needs every word (or its synonym), or, failing that, the most words.
 */
export type SearchResult = { doc: SearchDoc; snippet: string | null; score: number };

const normalize = (text: string) => text.toLocaleLowerCase().replace(/[፡።፣፤,.!?;:"'“”()]/g, ' ').replace(/\s+/g, ' ').trim();

function count(text: string, term: string): number {
  let n = 0;
  let i = text.indexOf(term);
  while (i !== -1 && n < 20) {
    n += i === 0 || text[i - 1] === ' ' ? 2 : 1;
    i = text.indexOf(term, i + term.length);
  }
  return n;
}

export function search(index: SearchIndex, query: string, limit = 30): SearchResult[] {
  const words = normalize(query).split(' ').filter((w) => w.length >= 2);
  if (!words.length) return [];

  const synonyms = index.synonyms.map((group) => group.map(normalize));
  const groups = words.map((word) => {
    const group = synonyms.find((g) => g.some((s) => s === word || (word.length >= 3 && s.startsWith(word))));
    return group ? [...new Set([word, ...group])] : [word];
  });

  const results: (SearchResult & { matched: number })[] = [];
  for (const doc of index.docs) {
    const title = normalize(doc.title);
    const texts = (doc.s ?? []).map(([, text]) => normalize(text));
    let matched = 0;
    let score = 0;
    let best: string | null = null;
    let bestScore = 0;

    for (const group of groups) {
      let groupScore = 0;
      for (const term of group) {
        groupScore += count(title, term) * 4;
        texts.forEach((text, i) => {
          const n = count(text, term);
          groupScore += n;
          if (n > bestScore) {
            bestScore = n;
            best = doc.s[i][1];
          }
        });
      }
      if (groupScore > 0) matched++;
      score += groupScore;
    }
    if (matched) results.push({ doc, snippet: best, score, matched });
  }

  const most = Math.max(0, ...results.map((r) => r.matched));
  return results
    .filter((r) => r.matched === most)
    .sort((a, b) => b.score - a.score)
    .slice(0, limit)
    .map(({ doc, snippet, score }) => ({ doc, snippet: snippet ? trimAround(snippet, words[0]) : null, score }));
}

function trimAround(text: string, word: string): string {
  const i = text.toLocaleLowerCase().indexOf(word);
  if (text.length <= 140 || i < 0) return text.slice(0, 140) + (text.length > 140 ? '…' : '');
  const start = Math.max(0, i - 50);
  return (start ? '…' : '') + text.slice(start, start + 140) + (start + 140 < text.length ? '…' : '');
}
