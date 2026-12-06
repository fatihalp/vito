import { Service } from '@/types/service';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { useDialog } from '@/hooks/use-dialog';

export default function Uninstall({ service }: { service: Service }) {
  const dialog = useDialog();
  const failedNode = service.name === 'nodejs' && service.status === 'installation_failed';
  const label = failedNode ? 'Remove Failed Record' : 'Uninstall';

  return (
    <DropdownMenuItem
      variant="destructive"
      onSelect={() =>
        dialog.confirm.open({
          title: failedNode ? 'Remove failed installation record' : 'Uninstall service',
          description: failedNode
            ? 'Remove this record from Vito. Any Node.js files on the server will stay in place.'
            : 'Are you sure you want to uninstall this service? This action cannot be undone.',
          variant: 'destructive',
          confirmLabel: label,
          method: 'delete',
          url: `/servers/${service.server_id}/services/${service.id}${failedNode ? '/failed-node-record' : ''}`,
        })
      }
    >
      {label}
    </DropdownMenuItem>
  );
}
