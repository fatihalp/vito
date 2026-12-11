import CopyableField from '@/components/copyable-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { requestErrorMessage } from '@/lib/request-error';
import axios from 'axios';
import { KeyRoundIcon } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';

export type McpAccessSettings = {
  url: string;
  token_id: number | null;
};

type TokenResponse = {
  token_id: number | null;
  token?: string;
};

export default function McpAccess({ serverId, access }: { serverId: number; access: McpAccessSettings }) {
  const [tokenId, setTokenId] = useState(access.token_id);
  const [token, setToken] = useState<string>();
  const [processing, setProcessing] = useState(false);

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

  return (
    <Card>
      <CardHeader className="p-6 pb-3">
        <div className="flex items-center gap-2">
          <div className="bg-muted flex size-7 shrink-0 items-center justify-center rounded-md">
            <KeyRoundIcon className="size-3.5" />
          </div>
          <div>
            <CardTitle className="text-sm font-semibold">MCP Access</CardTitle>
            <CardDescription className="text-xs">Connect an AI client to this server’s sites, workers, and deployments.</CardDescription>
          </div>
        </div>
      </CardHeader>

      <CardContent className="flex min-w-0 flex-col gap-4 px-6 pb-6">
        <div className="flex min-w-0 flex-col gap-2">
          <Label>Streamable HTTP URL</Label>
          <CopyableField value={access.url} className="h-9 min-w-0" />
          <p className="text-muted-foreground text-xs">
            Configure the client to send <code>Authorization: Bearer &lt;token&gt;</code>. The token can access secret values in site
            environment files.
          </p>
        </div>

        {token && (
          <div className="flex min-w-0 flex-col gap-2">
            <Label>New token</Label>
            <CopyableField key={tokenId} value={token} masked className="h-9 min-w-0" />
            <p className="text-muted-foreground text-xs">Copy this token now. It is shown only after generation.</p>
          </div>
        )}

        {tokenId !== null && (
          <p className="text-muted-foreground text-xs">Rotating or revoking the active token disconnects clients using it.</p>
        )}

        <div className="flex flex-wrap gap-2">
          <Button type="button" variant="outline" size="sm" disabled={processing} onClick={() => void updateToken('put')}>
            {tokenId === null ? 'Generate Token' : 'Rotate Token'}
          </Button>
          {tokenId !== null && (
            <Button type="button" variant="destructive" size="sm" disabled={processing} onClick={() => void updateToken('delete')}>
              Revoke Token
            </Button>
          )}
        </div>
      </CardContent>
    </Card>
  );
}
