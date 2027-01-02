import { LoaderCircleIcon } from 'lucide-react';
import CopyableField from '@/components/copyable-field';
import DateTime from '@/components/date-time';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useDialog } from '@/hooks/use-dialog';
import type { Server } from '@/types/server';

export default function PanelKey({ server }: { server: Server }) {
  const dialog = useDialog();
  const { public_key: publicKey, own, rotating, rotated_at: rotatedAt, error } = server.panel_key;

  return (
    <div className="space-y-1.5">
      <div className="flex items-center justify-between gap-2">
        <div className="flex items-center gap-2">
          <Label className="text-xs text-muted-foreground font-medium">Panel Access Key</Label>
          <Badge variant={own ? 'outline' : 'warning'}>{own ? 'Own key' : 'Shared key'}</Badge>
        </div>
        {!server.is_self && (
          <Button
            variant="link"
            size="sm"
            className="h-auto p-0 text-xs text-muted-foreground hover:text-foreground"
            disabled={rotating || server.status !== 'ready'}
            onClick={() =>
              dialog.confirm.open({
                title: `Rotate the SSH key of ${server.name}?`,
                description:
                  'The panel creates a new key for this server, checks that it can log in with it, and only then removes the old key from the server. Keys of your team are not changed.',
                variant: 'default',
                confirmLabel: 'Rotate Key',
                method: 'post',
                url: `/servers/${server.id}/settings/rotate-key`,
              })
            }
          >
            {rotating && <LoaderCircleIcon className="mr-1 size-3 animate-spin" />}
            {rotating ? 'Rotating...' : 'Rotate'}
          </Button>
        )}
      </div>
      <CopyableField value={publicKey} mono masked className="h-9" />
      {rotatedAt && (
        <p className="text-muted-foreground text-xs">
          Last rotated <DateTime date={rotatedAt} />
        </p>
      )}
      {error && <p className="text-destructive text-xs break-words">The last rotation did not finish: {error}</p>}
    </div>
  );
}
