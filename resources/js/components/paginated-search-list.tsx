import { ReactNode, RefObject } from 'react';
import { LinesSkeleton } from '@/components/lines-skeleton';
import { CommandGroup } from '@/components/ui/command';

export default function PaginatedSearchList({
  label,
  isEmpty,
  isFetching,
  hasNextPage,
  isFetchingNextPage,
  loadMoreRef,
  children,
}: {
  label: string;
  isEmpty: boolean;
  isFetching: boolean;
  hasNextPage: boolean;
  isFetchingNextPage: boolean;
  loadMoreRef: RefObject<HTMLDivElement | null>;
  children: ReactNode;
}) {
  if (isEmpty) {
    return isFetching ? (
      <LinesSkeleton label={`Loading ${label}`} lines={4} className="p-4" />
    ) : (
      <div className="text-muted-foreground py-6 text-center text-sm">No {label} found.</div>
    );
  }

  return (
    <CommandGroup>
      {children}
      {hasNextPage && (
        <div ref={loadMoreRef} className="text-muted-foreground flex justify-center py-2 text-xs">
          {isFetchingNextPage ? 'Loading more...' : 'Scroll for more'}
        </div>
      )}
    </CommandGroup>
  );
}
