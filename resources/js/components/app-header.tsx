import { SidebarTrigger } from '@/components/ui/sidebar';
import { ProjectSwitch } from '@/components/project-switch';
import { MailIcon, ChevronRightIcon, WifiIcon, WifiOffIcon } from 'lucide-react';
import { ServerSwitch } from '@/components/server-switch';
import { SiteSwitch } from '@/components/site-switch';
import { Link, usePage } from '@inertiajs/react';
import { SharedData } from '@/types';
import { Button } from '@/components/ui/button';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { useRealtimeRecord, type SocketStatus } from '@/hooks/use-socket-events';
import { SiteHeaderNav } from '@/components/site-header-nav';
import { SiteSshButton } from '@/components/site-ssh-button';
import { getDefaultSshUser, getSiteSshConnection } from '@/lib/ssh';

export function AppHeader({
  socketStatus,
  socketReconnect,
}: {
  socketStatus: SocketStatus;
  socketReconnect: () => void;
}) {
  const page = usePage<SharedData>();
  const initialSite = page.props.site;
  const initialServer = page.props.server;
  const site = useRealtimeRecord(initialSite, 'site');
  const server = useRealtimeRecord(initialServer, 'server');
  const sshConnection = site && server && initialSite?.id === site.id && initialServer?.id === server.id && site.server_id === server.id
    && server.ip && site.path?.startsWith('/') && site.path !== '/'
    ? getSiteSshConnection(server.ip, server.port || 22, getDefaultSshUser(server, initialServer.ssh_key_users ?? [], site.user), site.path)
    : null;

  return (
    <header className="@container/header bg-sidebar flex shrink-0 flex-col">
      <div className="flex min-h-14 flex-wrap items-center justify-between gap-1 border-b px-2 py-2 lg:px-4">
        <div className="flex min-w-0 items-center gap-1">
          <SidebarTrigger className="-ml-1 md:hidden" aria-label="Toggle navigation" aria-controls="app-navigation" />
          <div className="flex min-w-0 flex-wrap items-center gap-1 text-sm">
            <ProjectSwitch />
            <ChevronRightIcon className="text-muted-foreground/70 size-3 shrink-0" />
            <ServerSwitch />
            <ChevronRightIcon className="text-muted-foreground/70 size-3 shrink-0" />
            <SiteSwitch />
            {sshConnection && <SiteSshButton {...sshConnection} />}
          </div>
        </div>
        <div className="flex items-center gap-2">
          {page.props.auth.pendingInvitationsCount > 0 && (
            <Button variant="outline" size="sm" asChild className="border-brand/40 text-brand">
              <Link href={`${"/settings/projects"}#invitations`}>
                <MailIcon className="size-4" />
                <span className="hidden sm:inline">
                  {page.props.auth.pendingInvitationsCount} {page.props.auth.pendingInvitationsCount === 1 ? "invitation" : "invitations"}
                </span>
                <span className="sm:hidden">{page.props.auth.pendingInvitationsCount}</span>
              </Link>
            </Button>
          )}
          {socketStatus !== 'connected' && (
            <Tooltip>
              <TooltipTrigger asChild>
                <Button
                  variant="outline"
                  size="icon"
                  className="size-8"
                  onClick={socketReconnect}
                  disabled={socketStatus === 'connecting'}
                  aria-label={socketStatus === 'connecting' ? "Connecting to WebSocket" : "WebSocket disconnected, click to reconnect"}
                >
                  {socketStatus === 'connecting' ? <WifiIcon className="size-4 animate-pulse" /> : <WifiOffIcon className="size-4" />}
                </Button>
              </TooltipTrigger>
              <TooltipContent>
                {socketStatus === 'connecting' ? "Connecting to WebSocket..." : "WebSocket connection failed. Click to retry."}
              </TooltipContent>
            </Tooltip>
          )}

        </div>
      </div>
      <SiteHeaderNav site={site} server={server} />
    </header>
  );
}
