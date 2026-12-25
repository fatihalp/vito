import CopyableField from '@/components/copyable-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { useClipboard } from '@/hooks/use-clipboard';
import { useDialog } from '@/hooks/use-dialog';
import { requestErrorMessage } from '@/lib/request-error';
import { cn } from '@/lib/utils';
import type { McpLog } from '@/pages/server-settings/components/mcp-activity';
import axios from 'axios';
import { CopyIcon, KeyRoundIcon } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';

export type McpToolCategory = {
  name: string;
  tools: { name: string; read_only: boolean }[];
};

export type McpAccessSettings = {
  url: string;
  token_id: number | null;
  tool_categories: McpToolCategory[];
  logs: McpLog[];
};

type TokenResponse = {
  token_id: number | null;
  token?: string;
};

export default function McpAccess({ serverId, access }: { serverId: number; access: McpAccessSettings }) {
  const [tokenId, setTokenId] = useState(access.token_id);
  const [token, setToken] = useState<string>();
  const [processing, setProcessing] = useState(false);
  const { copy } = useClipboard();
  const dialog = useDialog();

  const updateToken = async (method: 'put' | 'delete') => {
    setProcessing(true);
    try {
      const { data } = await axios.request<TokenResponse>({
        method,
        url: `/servers/${serverId}/settings/mcp-token`,
        data: { token_id: tokenId },
        headers: { Accept: 'application/json' },
      });
      setTokenId(data.token_id);
      setToken(data.token);
      toast.success(method === 'delete' ? 'MCP token revoked.' : 'MCP token generated.');
    } catch (error) {
      toast.error(requestErrorMessage(error, 'Could not update MCP access.'));
    } finally {
      setProcessing(false);
    }
  };

  const confirmTokenChange = (method: 'put' | 'delete') => {
    dialog.confirm.open({
      title: method === 'put' ? 'Rotate MCP token' : 'Revoke MCP token',
      description: 'Every client that uses your current token loses access immediately.',
      variant: 'destructive',
      confirmLabel: method === 'put' ? 'Rotate Token' : 'Revoke Token',
      onConfirm: () => void updateToken(method),
    });
  };

  return (
    <Card>
      <CardHeader className="flex-row flex-wrap items-center justify-between gap-2 px-4 py-3 sm:px-6">
        <div className="flex items-center gap-2">
          <div className="bg-muted flex size-7 shrink-0 items-center justify-center rounded-md">
            <KeyRoundIcon className="size-3.5" />
          </div>
          <CardTitle className="text-sm font-semibold">MCP Access</CardTitle>
          <span className="text-muted-foreground text-xs">Your personal token</span>
        </div>
        <div className="flex flex-wrap gap-2">
          <Button
            type="button"
            variant="outline"
            size="sm"
            aria-haspopup="dialog"
            disabled={processing}
            onClick={() => dialog.mcpSetup.open({ serverId, url: access.url, tokenId, toolCategories: access.tool_categories })}
          >
            Setup
          </Button>
          <Button
            type="button"
            variant="outline"
            size="sm"
            disabled={processing}
            title={tokenId === null ? undefined : 'Rotating your token disconnects clients that use it.'}
            onClick={() => (tokenId === null ? void updateToken('put') : confirmTokenChange('put'))}
          >
            {tokenId === null ? 'Generate Token' : 'Rotate Token'}
          </Button>
          {tokenId !== null && (
            <Button
              type="button"
              variant="destructive"
              size="sm"
              disabled={processing}
              title="Revoking your token disconnects clients that use it."
              onClick={() => confirmTokenChange('delete')}
            >
              Revoke Token
            </Button>
          )}
        </div>
      </CardHeader>

      <CardContent className="@container flex min-w-0 flex-col gap-3 px-4 py-3 sm:px-6">
        <div className={cn('grid min-w-0 gap-3', token && '@lg:grid-cols-2')}>
          <div className="flex min-w-0 flex-col gap-1.5">
            <Label>Streamable HTTP URL</Label>
            <CopyableField value={access.url} className="h-8 min-w-0" />
          </div>
          {token && (
            <div className="flex min-w-0 flex-col gap-1.5">
              <Label>New token</Label>
              <CopyableField key={tokenId} value={token} masked className="h-8 min-w-0" />
            </div>
          )}
        </div>

        {token && (
          <div className="flex justify-end">
            <Button
              type="button"
              variant="outline"
              size="sm"
              disabled={processing}
              onClick={() => copy(`URL: ${access.url}\nToken: ${token}`)}
            >
              <CopyIcon />
              Copy URL and Token
            </Button>
          </div>
        )}
      </CardContent>
    </Card>
  );
}
