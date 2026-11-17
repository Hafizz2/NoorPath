import { API_URL } from '@/config';
import { localeStore } from '@/i18n';

/** No connection (or the server couldn't be reached at all). */
export class OfflineError extends Error {
  constructor() {
    super('offline');
  }
}

/** The server answered with an error status. */
export class ApiError extends Error {
  constructor(
    message: string,
    public status: number,
    public data: unknown,
  ) {
    super(message);
  }
}

let token: string | null = null;
let onUnauthorized: (() => void) | null = null;

export const setApiToken = (value: string | null) => {
  token = value;
};
export const getApiToken = () => token;

/** Called when a signed-in request is refused (token expired or deleted). */
export const setUnauthorizedHandler = (handler: () => void) => {
  onUnauthorized = handler;
};

type Options = {
  method?: 'GET' | 'POST' | 'DELETE';
  body?: unknown;
  auth?: boolean;
  timeoutMs?: number;
  query?: Record<string, string | number | undefined>;
};

export function apiUrl(path: string, query?: Options['query']) {
  const url = path.startsWith('http') ? path : API_URL + path;
  const params = Object.entries(query ?? {}).filter(([, v]) => v !== undefined) as [string, string | number][];
  if (!params.length) return url;
  const search = params.map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(String(v))}`).join('&');
  return url + (url.includes('?') ? '&' : '?') + search;
}

/** One request to the Rihla API, JSON in and out. Throws OfflineError or ApiError. */
export async function api<T>(path: string, { method = 'GET', body, auth = true, timeoutMs = 20000, query }: Options = {}): Promise<T> {
  const response = await rawFetch(apiUrl(path, query), {
    method,
    timeoutMs,
    headers: {
      Accept: 'application/json',
      'Accept-Language': localeStore.get(),
      ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
      ...(auth && token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: body !== undefined ? JSON.stringify(body) : undefined,
  });

  const data = await response.json().catch(() => null);
  if (!response.ok) {
    if (response.status === 401 && auth && token) onUnauthorized?.();
    const message =
      (data && typeof data === 'object' && 'message' in data && String((data as { message: unknown }).message)) || `HTTP ${response.status}`;
    throw new ApiError(message, response.status, data);
  }
  return data as T;
}

/** fetch() with a timeout; a network failure becomes OfflineError. */
export async function rawFetch(
  url: string,
  { timeoutMs = 20000, ...init }: RequestInit & { timeoutMs?: number } = {},
): Promise<Response> {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  try {
    return await fetch(url, { ...init, signal: controller.signal });
  } catch {
    throw new OfflineError();
  } finally {
    clearTimeout(timer);
  }
}

/** The first validation message of a 422 answer, for showing under a form. */
export function firstError(error: unknown): string | null {
  if (error instanceof ApiError && error.data && typeof error.data === 'object' && 'errors' in error.data) {
    const errors = (error.data as { errors: Record<string, string[]> }).errors;
    const first = Object.values(errors)[0];
    return first?.[0] ?? error.message;
  }
  return error instanceof Error ? error.message : null;
}
