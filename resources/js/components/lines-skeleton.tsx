import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';

const LINE_WIDTHS = ['w-3/5', 'w-4/5', 'w-2/5', 'w-11/12', 'w-1/2', 'w-3/4'];

export function LinesSkeleton({ label, lines = 6, className }: { label: string; lines?: number; className?: string }) {
  return (
    <div role="status" className={cn('flex flex-col gap-3', className)}>
      <span className="sr-only">{label}</span>
      {Array.from({ length: lines }, (_, index) => (
        <Skeleton key={index} className={cn('bg-muted-foreground/15 h-3.5', LINE_WIDTHS[index % LINE_WIDTHS.length])} />
      ))}
    </div>
  );
}
