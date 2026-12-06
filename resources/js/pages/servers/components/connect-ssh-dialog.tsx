import CopyableField from '@/components/copyable-field';
import type { DialogControlProps } from '@/components/dialogs/registry';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { SharedData } from '@/types';
import { Server } from '@/types/server';
import type { Site } from '@/types/site';
import { Link, usePage } from '@inertiajs/react';
import { TerminalIcon } from 'lucide-react';
import { useState } from 'react';

type ConnectSshDialogProps = DialogControlProps & {
  server: Server;
  site?: Pick<Site, 'domain' | 'path' | 'user'>;
};

function quoteShellArgument(value: string): string {
  return "'" + value.replaceAll("'", "'\"'\"'") + "'";
}

export default function ConnectSshDialog({ server, site, open, onOpenChange }: ConnectSshDialogProps) {
  const pageServer = usePage<SharedData>().props.server;
  const keyUsers = (pageServer?.id === server.id ? pageServer.ssh_key_users : undefined) ?? [];
  const serverUser = server.ssh_user || 'root';
  const preferredUser = site?.user || serverUser;
  const defaultUser = keyUsers.includes(preferredUser) ? preferredUser : (keyUsers.find((user) => user !== 'root') ?? keyUsers[0] ?? preferredUser);
  const serverUsers = server.ssh_users?.length ? server.ssh_users : [serverUser];
  const availableUsers = [...new Set([...keyUsers, ...(site ? [preferredUser, serverUser, 'root'] : serverUsers)])];
  const [selectedUser, setSelectedUser] = useState(defaultUser);

  const portFlag = server.port && server.port !== 22 ? ` -p ${server.port}` : '';
  const siteCommand = site ? `cd ${quoteShellArgument(site.path)} && exec "$SHELL" -i` : null;
  const command = siteCommand
    ? `ssh -t${portFlag} -l ${quoteShellArgument(selectedUser)} -- ${quoteShellArgument(server.ip)} ${quoteShellArgument(siteCommand)}`
    : `ssh${portFlag} ${selectedUser}@${server.ip}`;

  const sshPort = server.port && server.port !== 22 ? `:${server.port}` : '';
  const sshUrl = `ssh://${selectedUser}@${server.ip}${sshPort}`;

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-md">
        <DialogHeader>
          <div className="flex items-center gap-3">
            <div className="bg-primary/10 text-primary flex size-9 shrink-0 items-center justify-center rounded-lg">
              <TerminalIcon className="size-4" />
            </div>
            <div>
              <DialogTitle>Connect to {site?.domain ?? server.name}</DialogTitle>
              <DialogDescription>
                {site ? `Run this command in your terminal to connect to ${server.name} and open the site directory.` : `SSH access for ${server.ip}${sshPort}`}
              </DialogDescription>
            </div>
          </div>
        </DialogHeader>

        <div className="space-y-4 px-4 pb-2">
          {availableUsers.length > 1 && (
            <div className="space-y-1.5">
              <Label className="text-muted-foreground text-xs">SSH user</Label>
              <Select value={selectedUser} onValueChange={setSelectedUser}>
                <SelectTrigger className="h-9 w-full text-xs">
                  <SelectValue placeholder="Select user" />
                </SelectTrigger>
                <SelectContent>
                  {availableUsers.map((availableUser) => (
                    <SelectItem key={availableUser} value={availableUser}>
                      {availableUser}
                      {availableUser === defaultUser && ' (default)'}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          )}

          <div className="space-y-1.5">
            <Label className="text-muted-foreground text-xs">Command</Label>
            <div className="flex items-center gap-2">
              <CopyableField value={command} className="h-9 min-w-0 flex-1 font-mono text-xs" />
              {!site && (
                <Button size="sm" className="h-9 gap-1.5 shrink-0 cursor-pointer" asChild>
                  <a href={sshUrl}>
                    <TerminalIcon className="size-3.5" />
                    <span>Launch</span>
                  </a>
                </Button>
              )}
            </div>
          </div>
        </div>

        <DialogFooter className="flex items-center justify-between border-t pt-3">
          <Button variant="link" size="sm" className="text-muted-foreground h-auto p-0 text-xs" asChild>
            <Link href={`/servers/${server.id}/ssh-keys`}>Manage SSH keys</Link>
          </Button>
          <Button type="button" variant="outline" size="sm" onClick={() => onOpenChange(false)}>
            Close
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
