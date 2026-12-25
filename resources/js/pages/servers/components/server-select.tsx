import PaginatedSearchList from '@/components/paginated-search-list';
import { usePaginatedSearch } from '@/hooks/use-paginated-search';
import { type Server } from '@/types/server';
import { useState, useEffect, type ReactNode } from 'react';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Button } from '@/components/ui/button';
import { CheckIcon, ChevronsUpDownIcon, SettingsIcon } from 'lucide-react';
import { Command, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { cn } from '@/lib/utils';
import { Link, usePage } from '@inertiajs/react';
import { type SharedData } from '@/types';
import { Badge } from '@/components/ui/badge';

interface ServerSelectProps {
  value: string;
  projectId?: number | 'all';
  onValueChange?: (selectedServer?: Server) => void;
  
  onValueChangeAdvanced?: (value: string, server: Server) => void;
  id?: string;
  prefetch?: boolean;
  placeholder?: string;
  trigger?: ReactNode;
  className?: string;
  open?: boolean;
  onOpenChange?: (open: boolean) => void;
  footer?: ReactNode;
  header?: ReactNode;
  showIp?: boolean;
  excludeSelf?: boolean;
}

export default function ServerSelect({
  value,
  projectId,
  onValueChange,
  onValueChangeAdvanced,
  id,
  prefetch,
  placeholder = 'Select server...',
  trigger,
  className,
  open: controlledOpen,
  onOpenChange: controlledOnOpenChange,
  footer,
  header,
  showIp = true,
  excludeSelf = false,
}: ServerSelectProps) {
  const page = usePage<SharedData>();
  const [selected, setSelected] = useState<string>(value);
  const [picked, setPicked] = useState<Server>();

  useEffect(() => {
    setSelected(value);
  }, [value]);

  const activeProjectId = projectId ?? page.props.server?.project_id ?? page.props.auth.currentProject?.id;

  const { items, query, setQuery, open, handleOpenChange, ...pagination } = usePaginatedSearch<Server>({
    queryKey: ['servers', activeProjectId, excludeSelf],
    url: '/servers/json',
    params: { project_id: activeProjectId, exclude_self: excludeSelf ? 1 : undefined },
    prefetch,
    open: controlledOpen,
    onOpenChange: controlledOnOpenChange,
  });

  const servers = items.filter((s) => !excludeSelf || !s.is_self);
  const projectNames = new Map((page.props.auth.user.projects ?? []).map((project) => [project.id, project.name]));
  const showProjectName = (server: Server) =>
    activeProjectId === 'all' && (page.props.auth.projectScope === 'all' || server.project_id !== page.props.auth.currentProject?.id);

  const selectedServer = [...servers, ...(picked ? [picked] : [])].find((server) => String(server.id) === selected);

  const handleSelect = (server: Server, currentValue: string) => {
    const newSelected = currentValue === selected ? '' : currentValue;
    setSelected(newSelected);
    setPicked(server);
    handleOpenChange(false);

    
    if (onValueChangeAdvanced) {
      onValueChangeAdvanced(newSelected, server);
    } else if (onValueChange) {
      onValueChange(newSelected === '' ? undefined : server);
    }
  };

  const defaultTrigger = (
    <Button id={id} variant="outline" role="combobox" aria-expanded={open} className={cn('w-full justify-between', className)}>
      {selectedServer ? selectedServer.name : placeholder}
      <ChevronsUpDownIcon className="ml-2 size-4 shrink-0 opacity-50" />
    </Button>
  );

  return (
    <Popover open={open} onOpenChange={handleOpenChange}>
      <PopoverTrigger asChild>{trigger || defaultTrigger}</PopoverTrigger>
      <PopoverContent className="flex max-h-[400px] w-(--radix-popover-trigger-width) min-w-56 flex-col p-0" align="start">
        <Command shouldFilter={false} className="flex flex-col overflow-hidden">
          <CommandInput placeholder="Search server..." value={query} onValueChange={setQuery} />
          <CommandList data-slot="command-list" className="min-h-0 flex-1 overflow-y-auto" onWheel={(e) => e.stopPropagation()}>
            {header && <div className="border-b">{header}</div>}
            <PaginatedSearchList label="servers" isEmpty={servers.length === 0} {...pagination}>
              {servers.map((server: Server) => {
                const serverValue = String(server.id);
                return (
                  <CommandItem
                    key={`server-select-${server.id}`}
                    value={serverValue}
                    onSelect={() => handleSelect(server, serverValue)}
                    className="group flex items-center justify-between gap-2 cursor-pointer"
                  >
                    <div className="flex min-w-0 flex-1 items-center gap-2">
                      <span className="truncate">
                        {server.name}
                        {showIp && ` (${server.ip})`}
                      </span>
                      {showProjectName(server) && (
                        <Badge variant="outline" className="text-muted-foreground h-4 shrink-0 px-1.5 py-0 text-[10px] font-normal">
                          {projectNames.get(server.project_id)}
                        </Badge>
                      )}
                    </div>
                    <div className="flex items-center gap-1 shrink-0">
                      <Link
                        href={`/servers/${server.id}/settings`}
                        onClick={(e) => {
                          e.stopPropagation();
                          handleOpenChange(false);
                        }}
                        className="text-muted-foreground hover:text-foreground hover:bg-accent/80 p-1 rounded-sm transition-colors"
                        title={`${server.name} settings`}
                        aria-label={`${server.name} settings`}
                      >
                        <SettingsIcon className="size-3.5" />
                      </Link>
                      <CheckIcon className={cn('size-4', selected === serverValue ? 'opacity-100' : 'opacity-0')} />
                    </div>
                  </CommandItem>
                );
              })}
            </PaginatedSearchList>
          </CommandList>
          {footer && <div className="shrink-0 border-t">{footer}</div>}
        </Command>
      </PopoverContent>
    </Popover>
  );
}
