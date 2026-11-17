/**
 * "Today" as learners live it — the same calendar day the server uses
 * (config cms.timezone, Africa/Addis_Ababa: UTC+3 all year). Streaks and daily
 * tasks roll over at local midnight, not at the phone's UTC midnight.
 */
let timezone = 'Africa/Addis_Ababa';
const FALLBACK_OFFSET_MINUTES = 180;

export const setLearnerTimezone = (tz: string | undefined) => {
  if (tz) timezone = tz;
};

/** Y-m-d of a moment in the learner's timezone. */
export function dayOf(date: Date = new Date()): string {
  try {
    // en-CA formats as YYYY-MM-DD.
    return new Intl.DateTimeFormat('en-CA', { timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit' }).format(date);
  } catch {
    return new Date(date.getTime() + FALLBACK_OFFSET_MINUTES * 60000).toISOString().slice(0, 10);
  }
}

export const today = () => dayOf();

/** Y-m-d plus n days (n may be negative). */
export function addDays(day: string, n: number): string {
  const d = new Date(day + 'T12:00:00Z');
  d.setUTCDate(d.getUTCDate() + n);
  return d.toISOString().slice(0, 10);
}

export const isYesterdayOf = (day: string, other: string) => addDays(other, -1) === day;
