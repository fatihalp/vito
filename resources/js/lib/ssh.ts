import type { Server } from '@/types/server';

export function getDefaultSshUser(server: Server, keyUsers: string[], siteUser?: string): string {
  const preferredUser = siteUser || server.ssh_user || 'root';

  return keyUsers.includes(preferredUser) ? preferredUser : (keyUsers.find((user) => user !== 'root') ?? keyUsers[0] ?? preferredUser);
}

function quoteShellArgument(value: string): string {
  return "'" + value.replaceAll("'", "'\"'\"'") + "'";
}

export function getSiteSshConnection(host: string, port: number, user: string, directory: string) {
  const query = new URLSearchParams({ host, port: String(port), user, directory });
  const remoteCommand = `cd ${quoteShellArgument(directory)} && exec "$SHELL" -i`;

  return {
    url: `vito-ssh://connect?${query.toString().replaceAll('+', '%20')}`,
    command: `ssh -t -o ForwardAgent=no -p ${port} -l ${quoteShellArgument(user)} -- ${quoteShellArgument(host)} ${quoteShellArgument(remoteCommand)}`,
  };
}
