import { Skeleton } from '@/components/ui/skeleton';
import { useCallback, useEffect, useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import { CircleIcon, PlusIcon, RefreshCwIcon } from 'lucide-react';
import type { InertiaTableData, Row } from '@forjedio/inertia-table-react';
import { Server } from '@/types/server';
import { Service } from '@/types/service';
import ServerLayout from '@/layouts/server/layout';
import HeaderContainer from '@/components/header-container';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import Container from '@/components/container';
import { VitoTable } from '@/components/vito-table';
import { asRow } from '@/lib/inertia-table';
import InstallService from '@/pages/services/components/install';
import ServiceActions from '@/pages/services/components/service-actions';
import { cn } from '@/lib/utils';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';

type LiveStatus = {
  state: string;
  color: 'success' | 'danger' | 'warning' | 'gray';
};

type Page = {
  server: Server;
  services: InertiaTableData;
  refreshing: boolean;
};

const STATE_LABELS: Record<string, string> = {
  active: 'Running',
  inactive: 'Stopped',
  failed: 'Failed',
  activating: 'Activating',
  deactivating: 'Deactivating',
  reloading: 'Reloading',
  unknown: 'Unknown',
};

const COLOR_CLASSES: Record<string, string> = {
  success: 'text-neutral-500',
  danger: 'text-neutral-500',
  warning: 'text-neutral-500',
  gray: 'text-neutral-400',
};

function LiveStatusBadge({ status, unavailable }: { status?: LiveStatus; unavailable: boolean }) {
  if (!status && unavailable) {
    return <span className="text-muted-foreground text-xs">Status unavailable</span>;
  }

  if (!status) {
    return (
      <span role="status" aria-label="Loading live status">
        <Skeleton className="h-3 w-16" />
      </span>
    );
  }

  const label = STATE_LABELS[status.state] ?? status.state;
  const colorClass = COLOR_CLASSES[status.color] ?? COLOR_CLASSES.gray;

  return (
    <Tooltip>
      <TooltipTrigger asChild>
        <span className={cn('flex items-center gap-1.5 text-xs font-medium', colorClass)}>
          <CircleIcon className="size-2 fill-current" />
          <span>{label}</span>
        </span>
      </TooltipTrigger>
      <TooltipContent>
        <p>
          systemctl:{' '}
          <code className="font-mono">{status.state}</code>
        </p>
      </TooltipContent>
    </Tooltip>
  );
}

export default function ServicesIndex() {
  const page = usePage<Page>();
  const { server, services, refreshing } = page.props;
  const isOffline = server.status === 'disconnected';

  const form = useForm({});
  const [statusUnavailable, setStatusUnavailable] = useState(false);
  const [liveStatuses, setLiveStatuses] = useState<Record<number, LiveStatus>>({});

  const fetchLiveStatuses = useCallback(async () => {
    try {
      const res = await fetch(`/servers/${server.id}/services/live-statuses`, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      setStatusUnavailable(!res.ok);
      if (res.ok) setLiveStatuses(await res.json());
    } catch {
      setStatusUnavailable(true);
    }
  }, [server.id]);

  useEffect(() => {
    if (isOffline) return;
    fetchLiveStatuses();
    const interval = setInterval(() => {
      if (document.visibilityState === 'visible') fetchLiveStatuses();
    }, 10_000);
    return () => clearInterval(interval);
  }, [fetchLiveStatuses, isOffline]);

  const refresh = () => {
    form.post(`/servers/${server.id}/services/refresh`, { preserveScroll: true });
  };

  const busy = refreshing || form.processing;

  return (
    <ServerLayout>
      <Head title={`Services - ${server.name}`} />

      <Container>
        <HeaderContainer>
          <Heading title={'Services'} description="Here you can manage server's services" />
          <div className="flex items-center gap-2">
            <Button variant="outline" onClick={refresh} disabled={busy || isOffline}>
              <RefreshCwIcon className={cn(busy && 'animate-spin')} />
              <span className="hidden lg:block">Refresh</span>
            </Button>
            <InstallService>
              <Button disabled={isOffline}>
                <PlusIcon />
                <span className="hidden lg:block">Install</span>
              </Button>
            </InstallService>
          </div>
        </HeaderContainer>

        <VitoTable
          tableData={services}
          actions={(row: Row) => {
            const service = asRow<{ resource: Service }>(row, ['resource']).resource;
            const failedNode = service.name === 'nodejs' && service.status === 'installation_failed';
            return (
              <div className="flex items-center gap-3">
                {(!isOffline || failedNode) && <ServiceActions service={service} offline={isOffline} />}
                {isOffline ? (
                  <span className="text-muted-foreground text-xs">Live status unavailable</span>
                ) : (
                  <LiveStatusBadge status={liveStatuses[service.id]} unavailable={statusUnavailable} />
                )}
              </div>
            );
          }}
        />
      </Container>
    </ServerLayout>
  );
}
