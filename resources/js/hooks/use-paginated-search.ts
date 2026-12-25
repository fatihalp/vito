import { useEffect, useRef, useState } from 'react';
import { useInfiniteQuery } from '@tanstack/react-query';
import axios from 'axios';
import { withQuery } from '@/lib/url';

const PAGE_SIZE = 10;
const SEARCH_DELAY_MS = 300;

export function usePaginatedSearch<T>({
  queryKey,
  url,
  params = {},
  prefetch = false,
  open: controlledOpen,
  onOpenChange,
}: {
  queryKey: unknown[];
  url: string;
  params?: Parameters<typeof withQuery>[1];
  prefetch?: boolean;
  open?: boolean;
  onOpenChange?: (open: boolean) => void;
}) {
  const [internalOpen, setInternalOpen] = useState(false);
  const [query, setQuery] = useState('');
  const [debouncedQuery, setDebouncedQuery] = useState('');
  const loadMoreRef = useRef<HTMLDivElement>(null);
  const open = controlledOpen ?? internalOpen;
  const setOpen = onOpenChange ?? setInternalOpen;

  useEffect(() => {
    const timeoutId = setTimeout(() => setDebouncedQuery(query), SEARCH_DELAY_MS);

    return () => clearTimeout(timeoutId);
  }, [query]);

  const { data, isFetching, refetch, fetchNextPage, hasNextPage, isFetchingNextPage } = useInfiniteQuery<T[]>({
    queryKey: [...queryKey, debouncedQuery],
    queryFn: async ({ pageParam }) => {
      const response = await axios.get(withQuery(url, { ...params, query: debouncedQuery, page: pageParam as number }));
      if (!Array.isArray(response.data)) {
        throw new Error('Invalid list response');
      }
      return response.data;
    },
    enabled: open || prefetch,
    staleTime: Infinity,
    refetchOnMount: false,
    refetchOnWindowFocus: false,
    initialPageParam: 1,
    getNextPageParam: (lastPage, allPages) => (lastPage.length === PAGE_SIZE ? allPages.length + 1 : undefined),
  });

  const items = data?.pages.flat() ?? [];

  useEffect(() => {
    if (!open || !hasNextPage) return;

    let observer: IntersectionObserver | null = null;
    const timeoutId = setTimeout(() => {
      if (!loadMoreRef.current) return;

      observer = new IntersectionObserver(
        ([entry]) => {
          if (entry.isIntersecting && !isFetchingNextPage) void fetchNextPage();
        },
        { threshold: 0.1 },
      );
      observer.observe(loadMoreRef.current);
    }, 100);

    return () => {
      clearTimeout(timeoutId);
      observer?.disconnect();
    };
  }, [open, hasNextPage, isFetchingNextPage, fetchNextPage, items.length]);

  const handleOpenChange = (isOpen: boolean) => {
    setOpen(isOpen);
    if (isOpen) {
      void refetch();
    } else {
      setQuery('');
    }
  };

  return { items, query, setQuery, open, handleOpenChange, isFetching, hasNextPage, isFetchingNextPage, loadMoreRef };
}
