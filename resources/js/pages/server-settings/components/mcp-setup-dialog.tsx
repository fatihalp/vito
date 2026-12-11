import CopyableField from '@/components/copyable-field';
import type { DialogControlProps } from '@/components/dialogs/registry';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useClipboard } from '@/hooks/use-clipboard';
import { requestErrorMessage } from '@/lib/request-error';
import axios from 'axios';
import { CopyIcon } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

type McpSetupDialogProps = DialogControlProps & {
  serverId: number;
  url: string;
  tokenId: number | null;
};

export default function McpSetupDialog({ serverId, url, tokenId, open, onOpenChange }: McpSetupDialogProps) {
  const [token, setToken] = useState<string>();
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const revealRequest = useRef<AbortController | null>(null);
  const { copy } = useClipboard();

  useEffect(() => () => revealRequest.current?.abort(), []);

  const revealToken = async (activeTokenId: number) => {
    const controller = new AbortController();
    revealRequest.current = controller;
    setLoading(true);
    setError('');

    try {
      const { data } = await axios.post<{ token: string }>(
        `/servers/${serverId}/settings/mcp-token/${activeTokenId}/reveal`,
        {},
        { signal: controller.signal, headers: { Accept: 'application/json' } },
      );
      setToken(data.token);
    } catch (requestError) {
      if (!controller.signal.aborted) {
        setError(requestErrorMessage(requestError, 'Could not reveal the token.'));
      }
    } finally {
      if (!controller.signal.aborted) {
        setLoading(false);
      }
    }
  };

  const serverName = `pure-${serverId}`;
  const variable = `PURE_MCP_TOKEN_${serverId}`;
  const tokenPlaceholder = 'YOUR_MCP_TOKEN';
  const terminalSetup = `read -rs '${variable}?MCP token: '\nprintf '\\n'\nexport ${variable}`;
  const clients = [
    {
      id: 'codex',
      name: 'Codex',
      instructions: <>Add to <code>~/.codex/config.toml</code>. Set the token before starting Codex, then check <code>/mcp</code>.</>,
      config: `[mcp_servers.${serverName}]\nurl = ${JSON.stringify(url)}\nbearer_token_env_var = "${variable}"`,
    },
    {
      id: 'claude',
      name: 'Claude Code',
      instructions: <>Merge into the project’s <code>.mcp.json</code>. Set the token before starting Claude Code, then check <code>/mcp</code>.</>,
      config: JSON.stringify({
        mcpServers: {
          [serverName]: { type: 'http', url, headers: { Authorization: 'Bearer ${' + variable + '}' } },
        },
      }, null, 2),
    },
    {
      id: 'antigravity',
      name: 'Antigravity',
      instructions: <>In the IDE, open <strong>Manage MCP Servers → View raw config</strong>. In the desktop app, find the file under <strong>Customizations → Installed → MCP Servers</strong>. Merge the entry and replace <code>{tokenPlaceholder}</code>.</>,
      config: JSON.stringify({
        mcpServers: {
          [serverName]: { serverUrl: url, headers: { Authorization: `Bearer ${tokenPlaceholder}` } },
        },
      }, null, 2),
    },
  ];

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-2xl">
        <DialogHeader>
          <DialogTitle>MCP Setup</DialogTitle>
          <DialogDescription>Connect a client to this server.</DialogDescription>
        </DialogHeader>

        <div className="flex min-w-0 flex-col gap-4 p-4">
          <div className="flex min-w-0 flex-col gap-2">
            <CopyableField value={url} className="h-8 min-w-0" />
            {token ? (
              <>
                <CopyableField value={token} className="h-8 min-w-0" />
                <Button type="button" variant="outline" size="sm" className="self-start" onClick={() => copy(`URL: ${url}\nToken: ${token}`)}>
                  <CopyIcon />
                  Copy URL and Token
                </Button>
              </>
            ) : tokenId !== null ? (
              <Button type="button" variant="outline" size="sm" className="self-start" disabled={loading} onClick={() => void revealToken(tokenId)}>
                {loading ? 'Loading Token' : 'Show Token'}
              </Button>
            ) : (
              <p className="text-muted-foreground text-xs">Generate a token in MCP Access.</p>
            )}
            {error && <p role="alert" className="text-destructive text-xs">{error}</p>}
          </div>

          <Tabs defaultValue="codex">
            <TabsList className="w-full">
              {clients.map((client) => <TabsTrigger key={client.id} value={client.id}>{client.name}</TabsTrigger>)}
            </TabsList>
            {clients.map((client) => {
              const copyWithToken = client.id === 'antigravity' && token;
              return (
                <TabsContent key={client.id} value={client.id} className="flex min-w-0 flex-col gap-2">
                  <p className="text-muted-foreground text-xs">{client.instructions}</p>
                  <pre className="bg-muted/50 overflow-x-auto rounded-md border p-3 font-mono text-xs">{client.config}</pre>
                  <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="self-start"
                    onClick={() => copy(copyWithToken ? client.config.replace(tokenPlaceholder, copyWithToken) : client.config)}
                  >
                    <CopyIcon />
                    {copyWithToken ? 'Copy Config with Token' : 'Copy Config'}
                  </Button>
                  {client.id !== 'antigravity' && (
                    <details className="text-muted-foreground text-xs">
                      <summary className="cursor-pointer">Set the token in zsh</summary>
                      <pre className="bg-muted/50 overflow-x-auto rounded-md border p-3 font-mono">{terminalSetup}</pre>
                      {client.id === 'codex' && (
                        <p>For the macOS app, run <code>{`launchctl setenv ${variable} "$${variable}"`}</code> and reopen Codex.</p>
                      )}
                    </details>
                  )}
                </TabsContent>
              );
            })}
          </Tabs>
        </div>
      </DialogContent>
    </Dialog>
  );
}
