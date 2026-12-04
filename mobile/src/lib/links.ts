/** A Rihla web address (or path) → the app screen that shows it; unknown → home. Used for App Links (app/+native-intent.tsx). */
export function appPathFor(link: string): string {
  // Full address or just the path; drop the query and the /app prefix.
  const raw = /^[a-z][a-z0-9+.-]*:\/\//i.test(link) ? new URL(link).pathname : link.split(/[?#]/)[0];
  const path = ('/' + raw.replace(/^\/+/, '')).replace(/^\/app(?=\/|$)/, '') || '/';

  const rules: [RegExp, (m: RegExpMatchArray) => string][] = [
    [/^\/lessons\/(\d+)\/quiz/, (m) => `/quiz/${m[1]}`],
    [/^\/lessons\/(\d+)\/complete/, (m) => `/complete/${m[1]}`],
    [/^\/lessons\/(\d+)/, (m) => `/lesson/${m[1]}`],
    [/^\/paths\/(\d+)/, (m) => `/path/${m[1]}`],
    [/^\/community\/(\d+)/, (m) => `/post/${m[1]}`],
    [/^\/community\/?$/, () => '/community'],
    [/^\/guides\/([\w-]+)/, (m) => `/guide/${m[1]}`],
    [/^\/guides\/?$/, () => '/guides'],
    [/^\/courses\/?$/, () => '/courses'],
    [/^\/journey\/?$/, () => '/journey'],
    [/^\/checklist/, () => '/daily'],
    [/^\/profile\/edit/, () => '/profile-edit'],
    [/^\/profile/, () => '/profile'],
    [/^\/notifications/, () => '/inbox'],
    [/^\/search/, () => '/search'],
    [/^\/(about|terms)\/?$/, (m) => `/page/${m[1]}`],
  ];
  for (const [pattern, to] of rules) {
    const match = path.match(pattern);
    if (match) return to(match);
  }
  return '/';
}
