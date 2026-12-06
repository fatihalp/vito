import type { Server } from '@/types/server';

export function getDefaultSshUser(server: Server, keyUsers: string[], siteUser?: string): string {
  const preferredUser = siteUser || server.ssh_user || 'root';

  return keyUsers.includes(preferredUser) ? preferredUser : (keyUsers.find((user) => user !== 'root') ?? keyUsers[0] ?? preferredUser);
}
