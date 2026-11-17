import { search } from '@/content/search';
import type { SearchIndex } from '@/content/types';

const index: SearchIndex = {
  version: 1,
  synonyms: [['ሰላት', 'ሶላት', 'prayer']],
  docs: [
    { k: 'lesson', id: 1, title: 'How to pray', url: '/lessons/1', s: [[0, 'The five daily ሶላት and their times.']] },
    { k: 'guide', id: 2, title: 'Wudu', url: '/guides/wudu', s: [[0, 'Washing before prayer.']] },
    { k: 'task', id: 3, title: 'Morning adhkar', url: '/checklist', s: [] },
  ],
};

describe('offline search', () => {
  it('finds a word through its synonyms', () => {
    const ids = search(index, 'ሰላት').map((r) => r.doc.id);
    expect(ids).toEqual(expect.arrayContaining([1, 2]));
  });

  it('ranks a title match first', () => {
    expect(search(index, 'wudu')[0].doc.id).toBe(2);
  });

  it('ignores one-letter queries', () => {
    expect(search(index, 'a')).toEqual([]);
  });
});
