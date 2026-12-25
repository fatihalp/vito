import { ScrollArea, ScrollBar } from '@/components/ui/scroll-area';
import { ReactNode, useRef, useEffect, useState, useMemo } from 'react';
import { LinesSkeleton } from '@/components/lines-skeleton';
import { Button } from '@/components/ui/button';
import { ArrowDown } from 'lucide-react';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';
import { parseAnsi } from '@/lib/ansi';
import { isPendingLog } from '@/lib/log';

type LogOutputProps = {
  className?: string;
  isLoading?: boolean;
  error?: string | null;
  children: ReactNode;
};

export default function LogOutput({ className, isLoading = false, error, children }: LogOutputProps) {
  const rootRef = useRef<HTMLDivElement>(null);
  const endRef = useRef<HTMLDivElement>(null);
  const [autoScroll, setAutoScroll] = useState(true);

  const isPending = isLoading || isPendingLog(children);
  const formattedContent = useMemo(() => (typeof children === 'string' ? parseAnsi(children) : children), [children]);

  useEffect(() => {
    if (!autoScroll || !endRef.current) return;

    const viewport = endRef.current.closest<HTMLElement>('[data-slot="scroll-area-viewport"]');
    if (viewport) {
      viewport.scrollTop = viewport.scrollHeight;
    } else {
      endRef.current.scrollIntoView({ block: 'nearest' });
    }
  }, [children, autoScroll]);

  useEffect(() => {
    const viewport = rootRef.current?.querySelector<HTMLElement>('[data-slot="scroll-area-viewport"]');
    if (!viewport) return;
    let previous = viewport.scrollTop;
    const onScroll = () => {
      if (viewport.scrollTop < previous) setAutoScroll(false);
      previous = viewport.scrollTop;
    };
    viewport.addEventListener('scroll', onScroll, { passive: true });
    return () => viewport.removeEventListener('scroll', onScroll);
  }, []);

  return (
    <div
      ref={rootRef}
      className="relative w-full h-full flex flex-col flex-1 min-h-0"
      onWheelCapture={() => setAutoScroll(false)}
      onTouchMoveCapture={() => setAutoScroll(false)}
    >
      <ScrollArea
        className={cn(
          'bg-accent/50 text-accent-foreground relative h-[500px] w-full overflow-auto p-4 font-mono text-sm leading-relaxed break-all whitespace-pre-wrap',
          className,
        )}
      >
        {error ? (
          <p role="alert" className="text-destructive">{error}</p>
        ) : isPending ? (
          <LinesSkeleton label={isLoading ? 'Loading log' : 'Waiting for the job to start'} />
        ) : (
          <div>{formattedContent}</div>
        )}
        <div ref={endRef} />
        <ScrollBar orientation="vertical" />
      </ScrollArea>
      {!isPending && !error && (
        <Tooltip>
          <TooltipTrigger asChild>
            <Button
              variant="outline"
              size="icon"
              className="bg-accent! absolute right-4 bottom-4 z-10"
              aria-label={autoScroll ? "Disable auto-scroll" : "Enable auto-scroll"}
              aria-pressed={autoScroll}
              onClick={() => setAutoScroll(!autoScroll)}
            >
              <ArrowDown className={cn('h-4 w-4', autoScroll && 'animate-bounce')} />
            </Button>
          </TooltipTrigger>
          <TooltipContent side="left">{autoScroll ? "Disable auto-scroll" : "Enable auto-scroll"}</TooltipContent>
        </Tooltip>
      )}
    </div>
  );
}
