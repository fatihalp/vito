import { useCallback, useRef } from 'react';

export function useLatestRequest(): () => () => boolean {
  const latest = useRef(0);

  return useCallback(() => {
    const current = ++latest.current;

    return () => current === latest.current;
  }, []);
}
