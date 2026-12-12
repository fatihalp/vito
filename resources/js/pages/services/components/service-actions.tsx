import { TableActionTrigger } from '@/components/table-action-trigger';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Action } from '@/pages/services/components/action';
import { ResyncStats } from '@/pages/services/components/resync-stats';
import Uninstall from '@/pages/services/components/uninstall';
import Networking from '@/pages/services/components/networking';
import ConfigFile from '@/pages/services/components/config-file';
import InstallationLog from '@/pages/services/components/installation-log';
import { Service } from '@/types/service';
import { useDialog } from '@/hooks/use-dialog';
import { useConfigs } from '@/stores/bootstrap-store';
import { Link } from '@inertiajs/react';

export default function ServiceActions({ service, offline }: { service: Service; offline: boolean }) {
  const dialog = useDialog();
  const configs = useConfigs();
  const isNode = service.name === 'nodejs';
  const failedNode = isNode && service.status === 'installation_failed';
  const latestNodeVersion = configs?.service.services.nodejs?.versions[0];
  const canUpgradeNode = !offline && isNode && (service.status === 'ready' || failedNode)
    && latestNodeVersion && Number(latestNodeVersion) > Number(service.version);
  return (
    <div className="flex items-center gap-2">
      <DropdownMenu modal={false}>
        <DropdownMenuTrigger asChild>
          <TableActionTrigger />
        </DropdownMenuTrigger>
        <DropdownMenuContent align="start">
          {!failedNode && service.can_be_managed && (
            <>
              <Action type="start" service={service} />
              <Action type="stop" service={service} />
              <Action type="restart" service={service} />
              <Action type="reload" service={service} />
              <Action type="enable" service={service} />
              <Action type="disable" service={service} />
            </>
          )}
          {canUpgradeNode && (
            <DropdownMenuItem
              onSelect={() => dialog.confirm.open({
                title: `Upgrade to Node.js ${latestNodeVersion}`,
                description: `Replace the system Node.js package on this server with Node.js ${latestNodeVersion}. Applications using the system package may be affected.`,
                confirmLabel: 'Upgrade Node.js',
                method: 'post',
                url: `/servers/${service.server_id}/services`,
                data: { name: service.name, version: latestNodeVersion, upgrade_service_id: service.id },
              })}
            >
              Upgrade to Node.js {latestNodeVersion}
            </DropdownMenuItem>
          )}
          {failedNode && !offline && [
            { label: 'Retry Installation', replaceSystemNode: false },
            { label: 'Replace System Node.js', replaceSystemNode: true },
          ].map(({ label, replaceSystemNode }) => (
            <DropdownMenuItem
              key={label}
              onSelect={() => dialog.confirm.open({
                title: label,
                description: replaceSystemNode
                  ? `Install Node.js ${service.version} over the system package. Applications using the system Node.js may be affected.`
                  : undefined,
                confirmLabel: label,
                method: 'post',
                url: `/servers/${service.server_id}/services`,
                data: { name: service.name, version: service.version, retry_service_id: service.id, replace_system_node: replaceSystemNode },
              })}
            >
              {label}
            </DropdownMenuItem>
          ))}
          {service.supports_networking && (
            <>
              <DropdownMenuSeparator />
              <Networking service={service} />
            </>
          )}
          {service.type === 'log_analysis' && (
            <>
              <DropdownMenuSeparator />
              <ResyncStats service={service} />
            </>
          )}
          {service.type === 'webserver' && service.name === 'nginx' && (
            <>
              <DropdownMenuSeparator />
              <DropdownMenuItem asChild>
                <Link href={`/servers/${service.server_id}/limits`}>
                  Configure limits
                </Link>
              </DropdownMenuItem>
            </>
          )}
          {service.config_paths && service.config_paths.length > 0 && (
            <>
              <DropdownMenuSeparator />
              {service.config_paths.map((configPath) => (
                <ConfigFile key={configPath.name} service={service} configPath={configPath} />
              ))}
            </>
          )}
          {service.type === 'php' && (
            <>
              <DropdownMenuSeparator />
              <DropdownMenuItem asChild>
                <Link href={`/servers/${service.server_id}/limits`}>
                  Configure limits
                </Link>
              </DropdownMenuItem>
              <DropdownMenuItem onSelect={() => dialog.phpExtensions.open({ service })}>
                Extensions
              </DropdownMenuItem>
              <DropdownMenuItem onSelect={() => dialog.phpIni.open({ service, type: 'fpm' })}>
                Edit FPM ini
              </DropdownMenuItem>
              <DropdownMenuItem onSelect={() => dialog.phpIni.open({ service, type: 'cli' })}>
                Edit CLI ini
              </DropdownMenuItem>
              {!service.is_default && (
                <DropdownMenuItem
                  onSelect={() =>
                    dialog.confirm.open({
                      title: 'Make default CLI',
                      description: `Are you sure you want to make PHP ${service.version} the default CLI?`,
                      confirmLabel: 'Save',
                      method: 'post',
                      url: `/servers/${service.server_id}/php/${service.id}/default-cli`,
                      data: { version: service.version },
                    })
                  }
                >
                  Make default CLI
                </DropdownMenuItem>
              )}
            </>
          )}
          {(service.log || service.status === 'installation_failed') && (
            <>
              <DropdownMenuSeparator />
              <InstallationLog service={service} />
            </>
          )}
          <DropdownMenuSeparator />
          <Uninstall service={service} />
        </DropdownMenuContent>
      </DropdownMenu>
    </div>
  );
}
