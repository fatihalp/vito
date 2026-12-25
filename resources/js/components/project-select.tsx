import PaginatedSearchList from '@/components/paginated-search-list';
import { usePaginatedSearch } from '@/hooks/use-paginated-search';
import { type Project } from '@/types/project';
import { useState } from 'react';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Button } from '@/components/ui/button';
import { CheckIcon, ChevronsUpDownIcon } from 'lucide-react';
import { Command, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { cn } from '@/lib/utils';
import { ReactNode } from 'react';

interface ProjectSelectProps {
  value?: string;
  onValueChange: (value: string, project: Project) => void;
  placeholder?: string;
  trigger?: ReactNode;
  className?: string;
  open?: boolean;
  onOpenChange?: (open: boolean) => void;
  header?: ReactNode;
  footer?: ReactNode;
  prefetch?: boolean;
}

export function ProjectSelect({
  value,
  onValueChange,
  placeholder = 'Select project...',
  trigger,
  className,
  open: controlledOpen,
  onOpenChange: controlledOnOpenChange,
  header,
  footer,
  prefetch = false,
}: ProjectSelectProps) {
  const [picked, setPicked] = useState<Project>();
  const { items, query, setQuery, open, handleOpenChange, ...pagination } = usePaginatedSearch<Project>({
    queryKey: ['projects'],
    url: '/settings/projects/json',
    prefetch,
    open: controlledOpen,
    onOpenChange: controlledOnOpenChange,
  });

  const projects = items;
  const selectedProject = [...projects, ...(picked ? [picked] : [])].find((project) => project.id.toString() === value);

  const handleSelect = (project: Project) => {
    setPicked(project);
    onValueChange(project.id.toString(), project);
    handleOpenChange(false);
  };

  const defaultTrigger = (
    <Button variant="outline" role="combobox" aria-expanded={open} className={cn('w-full justify-between', className)}>
      {selectedProject ? selectedProject.name : placeholder}
      <ChevronsUpDownIcon className="ml-2 size-4 shrink-0 opacity-50" />
    </Button>
  );

  return (
    <Popover open={open} onOpenChange={handleOpenChange}>
      <PopoverTrigger asChild>{trigger || defaultTrigger}</PopoverTrigger>
      <PopoverContent className="flex max-h-(--radix-popover-content-available-height) w-(--radix-popover-trigger-width) min-w-56 flex-col p-0" align="start">
        <Command shouldFilter={false} className="flex min-h-0 flex-col overflow-hidden [&_[data-slot=command-input-wrapper]]:shrink-0">
          <CommandInput placeholder="Search project..." value={query} onValueChange={setQuery} />
          <CommandList className="min-h-0 max-h-none flex-1 overflow-y-auto" onWheel={(e) => e.stopPropagation()}>
            {header && <div className="bg-popover sticky top-0 z-10 border-b">{header}</div>}
            <PaginatedSearchList label="projects" isEmpty={projects.length === 0} {...pagination}>
              {projects.map((project: Project) => (
                <CommandItem
                  key={`project-select-${project.id}`}
                  value={project.id.toString()}
                  onSelect={() => handleSelect(project)}
                  className="truncate"
                >
                  {project.name}
                  <CheckIcon className={cn('ml-auto', value === project.id.toString() ? 'opacity-100' : 'opacity-0')} />
                </CommandItem>
              ))}
            </PaginatedSearchList>
          </CommandList>
          {footer && <div className="shrink-0 border-t">{footer}</div>}
        </Command>
      </PopoverContent>
    </Popover>
  );
}
