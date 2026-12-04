import { appPathFor } from '@/lib/links';

/**
 * Rihla links opened on a phone with the app (Android App Links: shared
 * stories, lessons, emails) arrive as the website's address, e.g.
 * https://rihla.yebirhandana.com/app/community/12. This turns them into the
 * app's own screen (/post/12). Anything unknown opens home.
 */
export function redirectSystemPath({ path }: { path: string; initial: boolean }): string {
  try {
    return appPathFor(path);
  } catch {
    return '/';
  }
}
