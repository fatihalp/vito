import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import { useQueryState } from '@/hooks/use-query-state';
import { toast } from 'sonner';
import { AlertCircleIcon, RefreshCwIcon, SearchIcon, SkullIcon } from 'lucide-react';
import { Server } from '@/types/server';
import ServerLayout from '@/layouts/server/layout';
import Heading from '@/components/heading';
import Container from '@/components/container';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { useDialog } from '@/hooks/use-dialog';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';

type Process = {
  pid: number;
  user: string;
  priority: number;
  cpu: number;
  memory: number;
  command: string;
};

type ProcessData = {
  processes: Process[];
  users: string[];
  error?: string | null;
};

type Page = {
  server: Server;
  processes: Process[];
  users: string[];
  error?: string | null;
};

const REFRESH_INTERVALS = [
  { label: 'Auto: Off', value: '0' },
  { label: '5s', value: '5000' },
  { label: '10s', value: '10000' },
  { label: '30s', value: '30000' },
];

function MetricValue({ value }: { value: number }) {
  if (value >= 50) {
    return (
      <Badge variant="destructive" className="h-5 px-1.5 text-[10px] font-mono font-medium">
        {value.toFixed(1)}%
      </Badge>
    );
  }
  if (value >= 20) {
    return (
      <Badge variant="warning" className="h-5 px-1.5 text-[10px] font-mono font-medium">
        {value.toFixed(1)}%
      </Badge>
    );
  }
  return (
    <span className={cn('font-mono text-xs', value > 0 ? 'text-foreground' : 'text-muted-foreground/60')}>
      {value.toFixed(1)}%
    </span>
  );
}

export default function Processes() {
  const page = usePage<Page>();
  const { server } = page.props;
  const dialog = useDialog();

  const [data, setData] = useState<ProcessData>({
    processes: page.props.processes,
    users: page.props.users,
    error: page.props.error,
  });
  const [loading, setLoading] = useState(false);
  const [search, setSearch] = useQueryState('search', '');
  const [interval, setIntervalValue] = useQueryState('interval', '0');
  const [selectedUser, setSelectedUser] = useQueryState<string>('user', 'all');
  const fetchingRef = useRef(false);

  useEffect(() => {
    setData({ processes: page.props.processes, users: page.props.users, error: page.props.error });
  }, [page.props.processes, page.props.users, page.props.error]);

  const fetchProcesses = useCallback(async () => {
    if (fetchingRef.current) return;
    fetchingRef.current = true;
    setLoading(true);
    try {
      const res = await fetch(`/servers/${server.id}/monitoring/processes/json`, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!res.ok) {
        throw new Error(`Failed to load processes (HTTP ${res.status})`);
      }
      setData(await res.json());
    } catch (error) {
      toast.error(error instanceof Error ? error.message : 'Failed to load processes');
    } finally {
      fetchingRef.current = false;
      setLoading(false);
    }
  }, [server.id]);

  useEffect(() => {
    if (interval === '0') return;
    const timer = setInterval(fetchProcesses, parseInt(interval));
    return () => clearInterval(timer);
  }, [interval, fetchProcesses]);

  const killProcess = ({ pid, user, command }: ProcessData['processes'][number]) => {
    dialog.confirm.open({
      title: 'Kill Process',
      description: `Process #${pid} of ${user} will be terminated: ${command.length > 200 ? `${command.slice(0, 200)}…` : command}`,
      confirmLabel: 'Kill',
      method: 'post',
      url: `/servers/${server.id}/monitoring/processes/kill`,
      data: { pid, user },
    });
  };

  const killUserProcesses = () => {
    if (selectedUser === 'all') return;
    dialog.confirm.open({
      title: `Kill all processes for "${selectedUser}"`,
      description: `All processes for user "${selectedUser}" will be terminated. Do you want to proceed?`,
      confirmLabel: 'Kill All',
      method: 'post',
      url: `/servers/${server.id}/monitoring/processes/kill-user`,
      data: { user: selectedUser },
    });
  };

  const filtered = useMemo(() => {
    return data.processes.filter((p) => {
      if (selectedUser !== 'all' && p.user !== selectedUser) {
        return false;
      }
      if (search.trim() !== '') {
        const q = search.toLowerCase();
        return p.command.toLowerCase().includes(q) || String(p.pid).includes(q) || p.user.toLowerCase().includes(q);
      }
      return true;
    });
  }, [data.processes, selectedUser, search]);

  return (
    <ServerLayout>
      <Head title={`Processes - ${server.name}`} />

      <Container>
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <Heading title="Process Manager" description="Running processes on this server, sorted by CPU usage" />

          <div className="flex items-center gap-1.5 flex-wrap sm:flex-nowrap">
            <div className="relative">
              <SearchIcon className="text-muted-foreground absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2" />
              <Input
                aria-label="Filter processes"
                placeholder="Filter command or PID..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                className="h-8 w-36 sm:w-44 pl-8 pr-6 text-xs bg-muted/30 border-muted-foreground/20 focus:bg-background transition-colors"
              />
              {search && (
                <button
                  type="button"
                  onClick={() => setSearch('')}
                  className="text-muted-foreground hover:text-foreground absolute top-1/2 right-2 -translate-y-1/2 text-xs leading-none"
                  aria-label="Clear filter"
                >
                  ✕
                </button>
              )}
            </div>

            <Select value={selectedUser} onValueChange={setSelectedUser}>
              <SelectTrigger aria-label="Filter by user" className="h-8 w-28 text-xs bg-muted/30 border-muted-foreground/20 hover:bg-muted/50">
                <SelectValue placeholder="All users" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="all">All users</SelectItem>
                {data.users.map((u) => (
                  <SelectItem key={u} value={u}>
                    {u}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>

            {selectedUser !== 'all' && (
              <Button variant="destructive" size="sm" className="h-8 px-2 text-xs gap-1" onClick={killUserProcesses}>
                <SkullIcon className="size-3.5" />
                <span className="hidden sm:inline">{`Kill processes for ${selectedUser}`}</span>
                <span className="sm:hidden">Kill</span>
              </Button>
            )}

            <Select value={interval} onValueChange={setIntervalValue}>
              <SelectTrigger
                className="h-8 w-[95px] text-xs bg-muted/30 border-muted-foreground/20 hover:bg-muted/50 gap-1 px-2"
                aria-label="Auto refresh"
              >
                {interval !== '0' && <span className="size-1.5 rounded-full bg-neutral-500 shrink-0 animate-pulse" />}
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                {REFRESH_INTERVALS.map((r) => (
                  <SelectItem key={r.value} value={r.value}>
                    {r.label}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>

            <TooltipProvider delayDuration={0}>
              <Tooltip>
                <TooltipTrigger asChild>
                  <Button
                    variant="outline"
                    size="icon"
                    className="size-8 shrink-0 bg-muted/30 border-muted-foreground/20 text-muted-foreground hover:text-foreground hover:bg-muted/50 cursor-pointer"
                    onClick={fetchProcesses}
                    disabled={loading}
                    aria-label="Refresh processes"
                  >
                    <RefreshCwIcon className={cn('size-3.5', loading && 'animate-spin')} />
                  </Button>
                </TooltipTrigger>
                <TooltipContent>Refresh processes</TooltipContent>
              </Tooltip>
            </TooltipProvider>
          </div>
        </div>

        {data.error && (
          <div className="mb-4 flex items-center justify-between rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive">
            <div className="flex items-center gap-2.5">
              <AlertCircleIcon className="size-4 shrink-0" />
              <div>
                <p className="text-xs font-semibold">Unable to fetch processes</p>
                <p className="text-[11px] text-destructive/80 font-mono">{data.error}</p>
              </div>
            </div>
            <Button variant="outline" size="sm" className="h-7 text-xs" onClick={fetchProcesses} disabled={loading}>
              <RefreshCwIcon className={cn('size-3', loading && 'animate-spin')} />
              Retry
            </Button>
          </div>
        )}

        <div className="overflow-hidden rounded-lg border border-border/60 bg-card">
          <Table>
            <TableHeader className="bg-muted/20">
              <TableRow className="h-8 hover:bg-transparent border-b border-border/60">
                <TableHead className="h-8 w-8 px-2 text-center text-xs">#</TableHead>
                <TableHead className="h-8 w-16 px-2 text-xs">PID</TableHead>
                <TableHead className="h-8 w-24 px-2 text-xs">User</TableHead>
                <TableHead className="h-8 w-14 px-2 text-right text-xs">Priority</TableHead>
                <TableHead className="h-8 w-20 px-2 text-right text-xs">CPU %</TableHead>
                <TableHead className="h-8 w-20 px-2 text-right text-xs">Memory %</TableHead>
                <TableHead className="h-8 px-2 text-xs">Command</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {filtered.length === 0 ? (
                <TableRow>
                  <TableCell colSpan={7} className="h-24 text-center text-xs text-muted-foreground">
                    {search ? "No processes match your filter." : "No processes found."}
                  </TableCell>
                </TableRow>
              ) : (
                filtered.map((p) => (
                  <TableRow key={p.pid} className="h-8 group hover:bg-muted/25 transition-colors border-b border-border/40">
                    <TableCell className="px-2 py-1 text-center">
                      <Tooltip>
                        <TooltipTrigger asChild>
                          <Button
                            variant="ghost"
                            size="icon"
                            onClick={() => killProcess(p)}
                            className="size-6 text-muted-foreground/30 hover:text-destructive hover:bg-destructive/10 opacity-40 group-hover:opacity-100 transition-opacity"
                            aria-label={`Kill PID ${p.pid}`}
                          >
                            <SkullIcon className="size-3" />
                          </Button>
                        </TooltipTrigger>
                        <TooltipContent side="right">
                          <span>Kill process #{p.pid}</span>
                        </TooltipContent>
                      </Tooltip>
                    </TableCell>
                    <TableCell className="px-2 py-1 font-mono text-xs text-muted-foreground">
                      {p.pid}
                    </TableCell>
                    <TableCell className="px-2 py-1 text-xs font-medium text-foreground truncate max-w-[100px]">
                      {p.user}
                    </TableCell>
                    <TableCell className="px-2 py-1 text-right font-mono text-xs text-muted-foreground">
                      {p.priority}
                    </TableCell>
                    <TableCell className="px-2 py-1 text-right">
                      <MetricValue value={p.cpu} />
                    </TableCell>
                    <TableCell className="px-2 py-1 text-right">
                      <MetricValue value={p.memory} />
                    </TableCell>
                    <TableCell className="px-2 py-1 font-mono text-xs text-foreground/80 max-w-lg truncate" title={p.command}>
                      {p.command}
                    </TableCell>
                  </TableRow>
                ))
              )}
            </TableBody>
          </Table>
        </div>

        <div className="flex items-center justify-between text-xs text-muted-foreground">
          <span>
            {filtered.length === 1 ? `${filtered.length} process shown` : `${filtered.length} processes shown`}
            {selectedUser !== 'all' && ` (user: ${selectedUser})`}
            {search && ` (filter: "${search}")`}
          </span>
          {data.processes.length > 0 && (
            <span>Total: {data.processes.length} processes</span>
          )}
        </div>
      </Container>
    </ServerLayout>
  );
}
