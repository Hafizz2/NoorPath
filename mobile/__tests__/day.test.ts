import { addDays, dayOf } from '@/learner/day';

describe("the learner's day (Africa/Addis_Ababa, UTC+3)", () => {
  it('rolls over at local midnight, not UTC midnight', () => {
    expect(dayOf(new Date('2026-11-17T20:59:00Z'))).toBe('2026-11-17');
    expect(dayOf(new Date('2026-11-17T21:01:00Z'))).toBe('2026-11-18');
  });

  it('adds days across months', () => {
    expect(addDays('2026-11-30', 1)).toBe('2026-12-01');
    expect(addDays('2026-03-01', -1)).toBe('2026-02-28');
  });
});
