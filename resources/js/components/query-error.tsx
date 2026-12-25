import { AlertCircleIcon, RefreshCwIcon } from 'lucide-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

export default function QueryError({ message, onRetry }: { message: string; onRetry: () => void }) {
  return (
    <div className="p-4">
      <Alert variant="destructive">
        <AlertCircleIcon className="size-4" />
        <AlertDescription className="flex flex-wrap items-center gap-2">
          {message}
          <Button type="button" variant="outline" size="sm" onClick={onRetry}>
            <RefreshCwIcon />
            Retry
          </Button>
        </AlertDescription>
      </Alert>
    </div>
  );
}
