import { LinesSkeleton } from '@/components/lines-skeleton';
import CopyableField from '@/components/copyable-field';
import type { DialogControlProps } from '@/components/dialogs/registry';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useClipboard } from '@/hooks/use-clipboard';
import { requestErrorMessage } from '@/lib/request-error';
import type { McpToolCategory } from '@/pages/server-settings/components/mcp-access';
import axios from 'axios';
import { CopyIcon } from 'lucide-react';
import { useEffect, useState } from 'react';

type McpSetupDialogProps = DialogControlProps & {
  serverId: number;
  url: string;
  tokenId: number | null;
  toolCategories: McpToolCategory[];
};

type TokenResult = { endpoint: string; token?: string; error?: string };

function ToolNames({ tools }: { tools: McpToolCategory['tools'] }) {
  if (tools.length === 0) return <span className="text-muted-foreground">—</span>;

  return (
    <ul className="flex flex-col gap-1">
      {tools.map((tool) => (
        <li key={tool.name}>
          <code className="text-xs">{tool.name}</code>
        </li>
      ))}
    </ul>
  );
}

export default function McpSetupDialog({ serverId, url, tokenId, toolCategories, open, onOpenChange }: McpSetupDialogProps) {
  const [result, setResult] = useState<TokenResult>();
  const { copy } = useClipboard();
  const endpoint = tokenId === null ? null : `/servers/${serverId}/settings/mcp-token/${tokenId}/reveal`;
  const current = open && result?.endpoint === endpoint ? result : undefined;
  const token = current?.token;

  useEffect(() => {
    if (!open || endpoint === null) return;

    const controller = new AbortController();

    axios.post<{ token: string }>(endpoint, {}, {
      signal: controller.signal,
      headers: { Accept: 'application/json' },
    }).then(({ data }) => {
      if (!controller.signal.aborted) setResult({ endpoint, token: data.token });
    }).catch((error) => {
      if (!controller.signal.aborted) setResult({ endpoint, error: requestErrorMessage(error, 'Could not load the token.') });
    });

    return () => controller.abort();
  }, [endpoint, open]);

  const serverName = `pure-${serverId}`;
  const authorization = `Bearer ${token ?? ''}`;
  const headers = { Authorization: authorization };
  const clients = [
    {
      id: 'codex',
      name: 'Codex',
      destination: <>Add or replace in <code>~/.codex/config.toml</code></>,
      config: `[mcp_servers.${serverName}]\nurl = ${JSON.stringify(url)}\nhttp_headers = { Authorization = ${JSON.stringify(authorization)} }`,
    },
    {
      id: 'claude',
      name: 'Claude Code',
      destination: <>Merge into <code>~/.claude.json</code></>,
      config: JSON.stringify({ mcpServers: { [serverName]: { type: 'http', url, headers } } }, null, 2),
    },
    {
      id: 'antigravity',
      name: 'Antigravity',
      destination: <>MCP Servers → Manage MCP Servers → View raw config</>,
      config: JSON.stringify({ mcpServers: { [serverName]: { serverUrl: url, headers } } }, null, 2),
    },
  ];

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-2xl">
        <DialogHeader>
          <DialogTitle>MCP Setup</DialogTitle>
          <DialogDescription className="sr-only">Connection settings for this MCP server.</DialogDescription>
        </DialogHeader>

        <div className="flex min-w-0 flex-col gap-3 p-4">
          {token ? (
            <>
              <div className="flex flex-wrap items-center gap-2">
                <CopyableField value={token} className="h-8 min-w-0 flex-1 basis-56" />
                <Button type="button" variant="outline" size="sm" onClick={() => copy(`URL: ${url}\nToken: ${token}`)}>
                  <CopyIcon />
                  Copy URL and Token
                </Button>
              </div>

              <Tabs defaultValue="codex">
                <TabsList className="w-full">
                  {clients.map((client) => <TabsTrigger key={client.id} value={client.id}>{client.name}</TabsTrigger>)}
                </TabsList>
                {clients.map((client) => (
                  <TabsContent key={client.id} value={client.id} className="flex min-w-0 flex-col gap-2">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <p className="text-muted-foreground text-xs">{client.destination}</p>
                      <Button type="button" variant="outline" size="sm" onClick={() => copy(client.config)}>
                        <CopyIcon />
                        Copy Config
                      </Button>
                    </div>
                    <pre className="bg-muted/50 rounded-md border p-3 font-mono text-xs break-all whitespace-pre-wrap">{client.config}</pre>
                  </TabsContent>
                ))}
              </Tabs>
            </>
          ) : current?.error ? (
            <p role="alert" className="text-destructive text-sm">{current.error}</p>
          ) : endpoint === null ? (
            <p role="status" className="text-muted-foreground text-sm">Generate a token in MCP Access.</p>
          ) : (
            <LinesSkeleton label="Loading token" lines={4} />
          )}

          <section aria-labelledby="mcp-tools-heading" className="flex min-w-0 flex-col gap-2">
            <h3 id="mcp-tools-heading" className="text-sm font-medium">Available Tools</h3>
            <div className="rounded-md border">
              <Table className="table-fixed">
                <TableHeader>
                  <TableRow>
                    <TableHead className="w-28">Category</TableHead>
                    <TableHead>Read only</TableHead>
                    <TableHead>Makes changes</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {toolCategories.map((category) => (
                    <TableRow key={category.name}>
                      <TableCell className="align-top text-xs font-medium">{category.name}</TableCell>
                      <TableCell className="align-top whitespace-normal">
                        <ToolNames tools={category.tools.filter((tool) => tool.read_only)} />
                      </TableCell>
                      <TableCell className="align-top whitespace-normal">
                        <ToolNames tools={category.tools.filter((tool) => !tool.read_only)} />
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>
          </section>
        </div>
      </DialogContent>
    </Dialog>
  );
}
