import { t } from '@/i18n';

/**
 * "Muslim since …" on the profile, as the web shows it (ProfileFields::longDate
 * and ::timeInIslam): in Amharic the Ethiopian calendar date people actually
 * use ("3 መጋቢት 2017 ዓ.ም"), otherwise "12 March 2025".
 */

const ETHIOPIC_MONTHS = ['መስከረም', 'ጥቅምት', 'ኅዳር', 'ታኅሣሥ', 'ጥር', 'የካቲት', 'መጋቢት', 'ሚያዝያ', 'ግንቦት', 'ሰኔ', 'ሐምሌ', 'ነሐሴ', 'ጳጉሜ'];
const ENGLISH_MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

/** "2025-03-12" → its parts, without time zones getting in the way. */
function parts(ymd: string) {
  const [y, m, d] = ymd.slice(0, 10).split('-').map(Number);
  return { y, m, d };
}

/** Gregorian → Ethiopian (Amete Mihret) via the Julian day number. */
export function toEthiopian(ymd: string) {
  const { y, m, d } = parts(ymd);
  const a = Math.floor((14 - m) / 12);
  const yy = y + 4800 - a;
  const mm = m + 12 * a - 3;
  const jdn = d + Math.floor((153 * mm + 2) / 5) + 365 * yy + Math.floor(yy / 4) - Math.floor(yy / 100) + Math.floor(yy / 400) - 32045;

  const days = jdn - 1723856;
  const r = ((days % 1461) + 1461) % 1461;
  const n = (r % 365) + 365 * Math.floor(r / 1460);
  return {
    year: 4 * Math.floor(days / 1461) + Math.floor(r / 365) - Math.floor(r / 1460),
    month: Math.floor(n / 30) + 1,
    day: (n % 30) + 1,
  };
}

export function longDate(ymd: string, locale: string): string {
  if (locale === 'am') {
    const e = toEthiopian(ymd);
    return `${e.day} ${ETHIOPIC_MONTHS[e.month - 1]} ${e.year} ዓ.ም`;
  }
  const { y, m, d } = parts(ymd);
  return `${d} ${ENGLISH_MONTHS[m - 1]} ${y}`;
}

/** "2 years, 3 months" / "5 months" / "12 days" since the shahada (whole calendar units, as Carbon's diff). */
export function timeInIslam(ymd: string, now: Date = new Date()): string {
  const { y, m, d } = parts(ymd);
  let years = now.getFullYear() - y;
  let months = now.getMonth() + 1 - m;
  let days = now.getDate() - d;
  if (days < 0) {
    months -= 1;
    days += new Date(now.getFullYear(), now.getMonth(), 0).getDate(); // days in last month
  }
  if (months < 0) {
    years -= 1;
    months += 12;
  }
  if (years < 0) return t(':count days', { count: 0 });

  if (years > 0) return months > 0 ? t(':years years, :months months', { years, months }) : t(':count years', { count: years });
  if (months > 0) return t(':count months', { count: months });
  return t(':count days', { count: days });
}
