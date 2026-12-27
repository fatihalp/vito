import { Server } from '@/types/server';
import { MetricsFilter } from '@/types/metric';
import { ResourceUsageChart } from '@/pages/monitoring/components/resource-usage-chart';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { useMetrics } from '@/pages/monitoring/components/use-metrics';
import { WifiOffIcon } from 'lucide-react';
import { kbToGb, mbToGb } from '@/lib/utils';

export default function MetricsCards({ server, filter, metric }: { server: Server; filter?: MetricsFilter; metric?: string }) {
  const query = useMetrics(server, filter);
  const history = query.data?.history ?? [];
  const current = query.data?.current;

  if (server.status === 'disconnected') {
    return (
      <div className="flex items-center gap-3 rounded-lg border border-dashed bg-muted/20 px-4 py-3.5 text-sm text-muted-foreground">
        <WifiOffIcon className="size-4 shrink-0" />
        <span>Live metrics are paused while the server is disconnected.</span>
      </div>
    );
  }

  return (
    <div className={metric ? 'grid grid-cols-1 gap-4' : 'grid grid-cols-1 gap-4 lg:grid-cols-3'} aria-busy={query.isFetching}>
      {query.isError && (
        <div role="status" className="col-span-full flex flex-wrap items-center justify-between gap-2 rounded-xl border border-warning/30 bg-warning/5 px-4 py-3 text-sm">
          <span>{query.data ? 'Metrics could not be refreshed. Showing the last available readings.' : 'Server metrics could not be loaded.'}</span>
          <Button variant="outline" size="sm" disabled={query.isFetching} onClick={() => void query.refetch()}>
            {query.isFetching ? 'Retrying…' : 'Retry'}
          </Button>
        </div>
      )}
      {query.isLoading && (
        <>
          {metric ? (
            <Skeleton className="h-[510px] w-full rounded-xl border shadow-xs" />
          ) : (
            <>
              <Skeleton className="h-[210px] w-full rounded-xl border shadow-xs" />
              <Skeleton className="h-[210px] w-full rounded-xl border shadow-xs" />
              <Skeleton className="h-[210px] w-full rounded-xl border shadow-xs" />
            </>
          )}
        </>
      )}
      {query.data && (
        <>
          {(!metric || metric === 'load') && (
            <ResourceUsageChart
              title={'CPU load'}
              label="CPU load"
              capacity={current?.cpu_cores ? `${current.cpu_cores} ${current.cpu_cores === 1 ? 'core' : 'cores'}` : undefined}
              dataKey="load"
              color="var(--color-chart-1)"
              chartData={history}
              link={`/servers/${server.id}/monitoring/processes`}
              single={metric !== undefined}
            />
          )}
          {(!metric || metric === 'memory') && (
            <ResourceUsageChart
              title={'Memory usage'}
              label="Memory usage"
              capacity={current?.memory_total ? `${kbToGb(current.memory_total)} GB total` : undefined}
              dataKey="memory_used_percent"
              color="var(--color-chart-2)"
              chartData={history}
              link={`/servers/${server.id}/monitoring/${encodeURIComponent(String('memory'))}`}
              formatter={(value) => `${Number(value).toFixed(2)}%`}
              valueFormatter={(value) => `${Number(value).toFixed(2)}%`}
              single={metric !== undefined}
            />
          )}
          {(!metric || metric === 'disk') && (
            <ResourceUsageChart
              title={'Disk usage'}
              label="Disk usage"
              capacity={current?.disk_total ? `${mbToGb(current.disk_total)} GB total` : undefined}
              dataKey="disk_used_percent"
              color="var(--color-chart-3)"
              chartData={history}
              link={`/servers/${server.id}/monitoring/disk-usage`}
              formatter={(value) => `${Number(value).toFixed(2)}%`}
              valueFormatter={(value) => `${Number(value).toFixed(2)}%`}
              single={metric !== undefined}
            />
          )}
        </>
      )}
    </div>
  );
}
