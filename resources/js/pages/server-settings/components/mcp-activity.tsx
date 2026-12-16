import DateTime from '@/components/date-time';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { HistoryIcon } from 'lucide-react';

export type McpLog = {
  id: number;
  user_name: string;
  tool: string;
  site_id: number | null;
  arguments: Record<string, unknown>;
  status: string;
  status_color: 'success' | 'warning' | 'danger';
  ip_address: string | null;
  created_at: string;
};

export default function McpActivity({ logs }: { logs: McpLog[] }) {
  return (
    <Card>
      <CardHeader className="flex-row items-center gap-2 px-4 py-3 sm:px-6">
        <div className="bg-muted flex size-7 shrink-0 items-center justify-center rounded-md">
          <HistoryIcon className="size-3.5" />
        </div>
        <CardTitle className="text-sm font-semibold">MCP Activity</CardTitle>
      </CardHeader>
      <CardContent className="px-4 py-3 sm:px-6">
        {logs.length === 0 ? (
          <p className="text-muted-foreground text-sm">No MCP tool calls yet.</p>
        ) : (
          <div className="rounded-md border">
            <Table className="table-fixed">
              <TableHeader>
                <TableRow>
                  <TableHead className="w-24">Time</TableHead>
                  <TableHead className="w-32">User</TableHead>
                  <TableHead className="w-40">Tool</TableHead>
                  <TableHead>Arguments</TableHead>
                  <TableHead className="w-24">Status</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {logs.map((log) => {
                  const argumentsText = JSON.stringify(log.arguments);

                  return (
                    <TableRow key={log.id}>
                      <TableCell className="text-xs">
                        <DateTime date={log.created_at} relative />
                      </TableCell>
                      <TableCell className="truncate text-xs" title={log.ip_address ?? undefined}>
                        {log.user_name}
                      </TableCell>
                      <TableCell className="truncate">
                        <code className="text-xs">{log.tool}</code>
                      </TableCell>
                      <TableCell className="max-w-0 truncate font-mono text-xs" title={argumentsText}>
                        {argumentsText}
                      </TableCell>
                      <TableCell>
                        <Badge variant={log.status_color}>{log.status}</Badge>
                      </TableCell>
                    </TableRow>
                  );
                })}
              </TableBody>
            </Table>
          </div>
        )}
      </CardContent>
    </Card>
  );
}
