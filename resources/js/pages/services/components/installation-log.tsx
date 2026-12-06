import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { Service } from '@/types/service';
import { useDialog } from '@/hooks/use-dialog';
import { Link } from '@inertiajs/react';

export default function InstallationLog({ service }: { service: Service }) {
  const dialog = useDialog();

  if (!service.log) {
    if (service.status !== 'installation_failed') {
      return null;
    }

    return (
      <DropdownMenuItem asChild>
        <Link href={`/servers/${service.server_id}/logs`} data={{ search: `-install-${service.name}-${service.version}.log` }}>
          Installation Log
        </Link>
      </DropdownMenuItem>
    );
  }

  const logId = service.log.id;

  return (
    <DropdownMenuItem onSelect={() => dialog.logViewer.open({ serverId: service.server_id, logId, title: 'Installation Log' })}>
      Installation Log
    </DropdownMenuItem>
  );
}
