import PaginatedSearchList from '@/components/paginated-search-list';
import { usePaginatedSearch } from '@/hooks/use-paginated-search';
import { type Site } from '@/types/site';
import { Fragment, useState, useEffect, type ReactNode } from 'react';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Button } from '@/components/ui/button';
import { CheckIcon, ChevronsUpDownIcon } from 'lucide-react';
import { Command, CommandInput, CommandItem, CommandList, CommandSeparator } from '@/components/ui/command';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

interface SiteSelectProps {
  serverId?: number;
  currentServerId?: number;
  value: string;
  valueBy?: keyof Site;
  onValueChange?: (selectedSite?: Site) => void;
  
  onValueChangeAdvanced?: (value: string, site: Site) => void;
  id?: string;
  prefetch?: boolean;
  placeholder?: string;
  trigger?: ReactNode;
  className?: string;
  open?: boolean;
  onOpenChange?: (open: boolean) => void;
  footer?: ReactNode;
}

export default function SiteSelect({
  serverId,
  currentServerId,
  value,
  valueBy = 'id',
  onValueChange,
  onValueChangeAdvanced,
  id,
  prefetch,
  placeholder = 'Select site...',
  trigger,
  className,
  open: controlledOpen,
  onOpenChange: controlledOnOpenChange,
  footer,
}: SiteSelectProps) {
  const [selected, setSelected] = useState<string>(value);
  const [picked, setPicked] = useState<Site>();

  const activeCurrentServerId = currentServerId ?? serverId;

  useEffect(() => {
    setSelected(value);
  }, [value]);

  const { items, query, setQuery, open, handleOpenChange, ...pagination } = usePaginatedSearch<Site>({
    queryKey: ['sites', activeCurrentServerId],
    url: '/sites/json',
    params: { current_server_id: activeCurrentServerId },
    prefetch,
    open: controlledOpen,
    onOpenChange: controlledOnOpenChange,
  });

  const sites = items;

  const selectedSite = [...sites, ...(picked ? [picked] : [])].find((site) => String(site[valueBy] as Site[keyof Site]) === selected);

  const handleSelect = (site: Site, currentValue: string) => {
    const newSelected = currentValue === selected ? '' : currentValue;
    setSelected(newSelected);
    setPicked(site);
    handleOpenChange(false);

    
    if (onValueChangeAdvanced) {
      onValueChangeAdvanced(newSelected, site);
    } else if (onValueChange) {
      onValueChange(newSelected === '' ? undefined : site);
    }
  };

  const defaultTrigger = (
    <Button id={id} variant="outline" role="combobox" aria-expanded={open} className={cn('w-full justify-between', className)}>
      <span className="truncate">{selectedSite ? selectedSite.name ?? selectedSite.domain : placeholder}</span>
      <ChevronsUpDownIcon className="ml-2 size-4 shrink-0 opacity-50" />
    </Button>
  );

  return (
    <Popover open={open} onOpenChange={handleOpenChange}>
      <PopoverTrigger asChild>{trigger || defaultTrigger}</PopoverTrigger>
      <PopoverContent className="flex max-h-[400px] w-(--radix-popover-trigger-width) min-w-64 flex-col p-0" align="start">
        <Command shouldFilter={false} className="flex flex-col overflow-hidden">
          <CommandInput placeholder="Search by name, domain or server..." value={query} onValueChange={setQuery} />
          <CommandList data-slot="command-list" className="min-h-0 flex-1 overflow-y-auto" onWheel={(e) => e.stopPropagation()}>
            <PaginatedSearchList label="sites" isEmpty={sites.length === 0} {...pagination}>
              {sites.map((site: Site, index) => {
                const siteValue = String(site[valueBy] as Site[keyof Site]);
                const isOtherServer = Boolean(activeCurrentServerId && site.server_id !== activeCurrentServerId);
                const showServerName = (isOtherServer || !activeCurrentServerId) && Boolean(site.server?.name);

                return (
                  <Fragment key={`site-select-${site.id}`}>
                    {isOtherServer && index > 0 && sites[index - 1].server_id === activeCurrentServerId && (
                      <CommandSeparator alwaysRender className="h-6 bg-transparent" />
                    )}
                  <CommandItem
                    value={siteValue}
                    onSelect={() => handleSelect(site, siteValue)}
                    className="flex items-center justify-between gap-2"
                  >
                    <div className="flex min-w-0 items-center gap-2">
                      <div className="min-w-0">
                        <span className={cn('block truncate', isOtherServer && 'text-muted-foreground')}>{site.name ?? site.domain}</span>
                        {site.name && <span className="text-muted-foreground block truncate text-xs">{site.domain}</span>}
                      </div>
                      {showServerName && (
                        <Badge variant="outline" className="text-muted-foreground h-4 shrink-0 px-1.5 py-0 text-[10px] font-normal">
                          {site.server?.name}
                        </Badge>
                      )}
                    </div>
                    <CheckIcon className={cn('ml-auto size-4 shrink-0', selected === siteValue ? 'opacity-100' : 'opacity-0')} />
                  </CommandItem>
                  </Fragment>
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
