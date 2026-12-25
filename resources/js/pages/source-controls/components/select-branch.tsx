import React, { useState, useEffect } from 'react';
import { useLatestRequest } from '@/hooks/use-latest-request';
import { Input } from '@/components/ui/input';
import { Combobox } from '@/components/ui/combobox';
import { Button } from '@/components/ui/button';
import { RefreshCw } from 'lucide-react';
import InputError from '@/components/ui/input-error';

interface SelectBranchProps {
  sourceControlId: string;
  repository: string;
  value: string;
  onValueChange: (value: string) => void;
  placeholder?: string;
}

export default function SelectBranch({ sourceControlId, repository, value, onValueChange, placeholder = 'Enter branch' }: SelectBranchProps) {
  const [branches, setBranches] = useState<string[]>([]);
  const beginRequest = useLatestRequest();
  const [gettingBranches, setGettingBranches] = useState(false);
  const [error, setError] = useState<string | undefined>(undefined);

  const refresh = async () => {
    fetchBranches(false);
  };

  const fetchBranches = async (useCache: boolean = true) => {
    const isLatest = beginRequest();
    setBranches([]);
    setError(undefined);
    setGettingBranches(false);

    if (!sourceControlId || !repository) {
      return;
    }

    setGettingBranches(true);


    try {
      const response = await fetch(
        `/settings/source-controls/${sourceControlId}/branches${useCache ? '' : '/nocache'}/${encodeURIComponent(repository)}`,
        { headers: { Accept: 'application/json' } },
      );
      const data = await response.json();
      if (!isLatest()) return;

      if (!response.ok) {
        throw new Error(data?.message || 'Failed to fetch branches.');
      }

      setBranches(data);

      if (data.length === 1) {
        onValueChange(data[0]);
      } else if (data.length > 0 && !data.includes(value)) {
        onValueChange('');
      }
    } catch (error) {
      if (!isLatest()) return;
      setError(error instanceof Error ? error.message : 'Failed to fetch branches.');
      setBranches([]);
    } finally {
      if (isLatest()) setGettingBranches(false);
    }
  };

  useEffect(() => {
    fetchBranches();
  }, [sourceControlId, repository]);

  const comboboxItems = branches.map((branch) => ({
    value: branch,
    label: branch,
  }));

  return (
    <div className="space-y-1.5">
      <div className="flex items-center gap-2">
        {gettingBranches && <Input id="branch" type="text" value="" disabled={true} placeholder="Fetching..." />}
        {!gettingBranches && (branches.length === 0 || !sourceControlId || !repository) && (
          <Input id="branch" type="text" value={value ?? ''} onChange={(e) => onValueChange(e.target.value)} placeholder={placeholder} />
        )}
        {!gettingBranches && branches.length !== 0 && sourceControlId && repository && (
          <Combobox
            items={comboboxItems}
            value={value}
            searchText="Filter branches..."
            noneFoundText="No branches found..."
            onValueChange={onValueChange}
          />
        )}
        <Button variant="outline" type="button" disabled={gettingBranches || !sourceControlId || !repository} onClick={refresh} aria-label="Refresh branches">
          <RefreshCw className={gettingBranches ? 'animate-spin' : ''} />
        </Button>
      </div>
      <InputError message={error} />
    </div>
  );
}
