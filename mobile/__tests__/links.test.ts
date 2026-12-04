import { appPathFor } from '@/lib/links';

describe('appPathFor (shared Rihla links open the right app screen)', () => {
  it('maps web addresses to app screens', () => {
    expect(appPathFor('https://rihla.yebirhandana.com/app/community/12')).toBe('/post/12');
    expect(appPathFor('https://rihla.yebirhandana.com/app/lessons/5?review=1')).toBe('/lesson/5');
    expect(appPathFor('/app/lessons/5/quiz')).toBe('/quiz/5');
    expect(appPathFor('/app/paths/3')).toBe('/path/3');
    expect(appPathFor('/app/guides/wudu-steps')).toBe('/guide/wudu-steps');
    expect(appPathFor('/app/checklist')).toBe('/daily');
    expect(appPathFor('/app/about')).toBe('/page/about');
  });

  it('sends anything unknown home', () => {
    expect(appPathFor('https://rihla.yebirhandana.com/app/something-new')).toBe('/');
    expect(appPathFor('/app')).toBe('/');
  });
});
