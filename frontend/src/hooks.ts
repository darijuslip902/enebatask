import { useCallback, useEffect, useState } from 'react';

/**
 * Runs an API call and tracks loading / error / data.
 * `key` decides when to load again (e.g. the query string).
 */
export function useApi<T>(load: () => Promise<T>, key: string) {
  const [data, setData] = useState<T | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    let cancelled = false; // ignore answers that arrive after the user moved on
    setLoading(true);
    setError(null);
    load()
      .then((result) => !cancelled && setData(result))
      .catch((e: Error) => !cancelled && setError(e.message))
      .finally(() => !cancelled && setLoading(false));
    return () => {
      cancelled = true;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key, attempt]);

  const reload = useCallback(() => setAttempt((a) => a + 1), []);
  return { data, error, loading, reload };
}

/** Updates the browser tab title. */
export function useTitle(title: string) {
  useEffect(() => {
    document.title = title ? `${title} | GameVault` : 'GameVault - Game keys marketplace (demo)';
  }, [title]);
}
