import { useCallback, useState } from 'react';
import axios from 'axios';
import { toast } from 'sonner';
import { useLatestRequest } from '@/hooks/use-latest-request';
import { errorMessage } from '@/lib/errors';

export type ProviderDomain = {
  id: string;
  name: string;
  status: string;
};

export function useProviderDomains({ includeExisting }: { includeExisting: boolean }) {
  const [domains, setDomains] = useState<ProviderDomain[]>([]);
  const [loading, setLoading] = useState(false);
  const beginRequest = useLatestRequest();

  const clear = useCallback(() => {
    beginRequest();
    setDomains([]);
    setLoading(false);
  }, [beginRequest]);

  const load = useCallback(
    async (providerId: string, refresh = false): Promise<ProviderDomain[]> => {
      clear();
      if (!providerId) return [];

      const isLatest = beginRequest();
      setLoading(true);
      try {
        const response = await axios.get<ProviderDomain[]>(`/domains/${providerId}/${refresh ? 'refresh' : 'available'}`, {
          params: includeExisting ? { all: 1 } : {},
        });
        if (!isLatest()) return [];
        setDomains(response.data);
        return response.data;
      } catch (error) {
        if (isLatest()) toast.error(errorMessage(error, 'Failed to fetch provider domains.'));
        return [];
      } finally {
        if (isLatest()) setLoading(false);
      }
    },
    [beginRequest, clear, includeExisting],
  );

  return { domains, loading, load, clear };
}
